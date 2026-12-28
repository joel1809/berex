<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StockAdjustmentRequest;
use App\Http\Requests\StockEntryRequest;
use App\Models\Arrival;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\ArrivalService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockController extends Controller
{
    public function __construct(private StockService $stockService, private ArrivalService $arrivalService) {}

    /**
     * Lots in stock, with their expiry status.
     */
    public function batches(Request $request): View
    {
        $filter = $request->query('expiry');

        $batches = StockBatch::query()
            ->with(['product', 'supplier', 'arrival'])
            ->available()
            ->when($filter === 'expired', fn ($query) => $query->whereDate('expires_at', '<', today()))
            ->when($filter === 'soon', fn ($query) => $query->whereDate('expires_at', '>=', today())->whereDate('expires_at', '<=', today()->addDays(StockBatch::EXPIRY_WARNING_DAYS)))
            ->when($filter === 'watch', fn ($query) => $query->expiringWithin(StockBatch::EXPIRY_WARNING_DAYS))
            ->when($request->query('q'), fn ($query, $term) => $query->where(fn ($inner) => $inner
                ->where('lot_number', 'like', "%{$term}%")
                ->orWhereHas('product', fn ($product) => $product->search($term))))
            ->fefo()
            ->paginate(20)
            ->withQueryString();

        return view('admin.stock.batches', [
            'batches' => $batches,
            'stats' => [
                'batches' => StockBatch::query()->available()->count(),
                'expired' => StockBatch::query()->available()->whereDate('expires_at', '<', today())->count(),
                'soon' => StockBatch::query()->available()->whereDate('expires_at', '>=', today())->whereDate('expires_at', '<=', today()->addDays(StockBatch::EXPIRY_WARNING_DAYS))->count(),
                'value' => (float) StockBatch::query()->available()->selectRaw('coalesce(sum(quantity * coalesce(unit_cost, 0)), 0) as stock_value')->value('stock_value'),
            ],
        ]);
    }

    public function movements(Request $request): View
    {
        $request->validate(['type' => ['nullable', Rule::enum(StockMovementType::class)]]);

        return view('admin.stock.movements', [
            'movements' => StockMovement::query()
                ->with(['product', 'batch.arrival', 'user', 'order'])
                ->when($request->query('type'), fn ($query, $type) => $query->where('type', $type))
                ->when($request->query('q'), fn ($query, $term) => $query->whereHas('product', fn ($product) => $product->search($term)))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'types' => StockMovementType::cases(),
        ]);
    }

    /**
     * The arrival the form was opened for is offered even if it was archived in the meantime: the lot would otherwise
     * be received outside any arrival, and its purchase never paid.
     */
    public function createEntry(Request $request): View
    {
        $selectedArrival = Arrival::find($request->integer('arrival') ?: null);

        return view('admin.stock.entry', [
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'reference', 'unit']),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
            'arrivals' => Arrival::query()->where(fn ($query) => $query->open()->orWhereKey($selectedArrival?->id))->orderByDesc('year')->orderByDesc('number')->get(),
            'selectedProductId' => $request->integer('product') ?: null,
            'selectedArrival' => $selectedArrival,
        ]);
    }

    public function storeEntry(StockEntryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $product = Product::findOrFail($data['product_id']);

        $batch = $this->arrivalService->receiveLot($product, $data, $request->user());
        $message = "Réception enregistrée : {$product->quantityLabel((int) $data['quantity'])} (lot {$data['lot_number']}).";

        if ($batch->arrival_id !== null) {
            return redirect()->route('admin.arrivals.show', $batch->arrival_id)->with('success', $message);
        }

        return redirect()->route('admin.products.show', $product)->with('success', $message);
    }

    public function adjust(StockAdjustmentRequest $request, StockBatch $batch): RedirectResponse
    {
        $this->stockService->adjust($batch, $request->integer('counted_quantity'), $request->validated('reason'), $request->user());

        return back()->with('success', 'Stock du lot ajusté.');
    }

    /**
     * Correct the purchase cost of a lot already received: the stock value, the arrival's cost,
     * its payment to the supplier and the margins are all computed from it, past sales included.
     */
    public function updateCost(Request $request, StockBatch $batch): RedirectResponse
    {
        $validated = $request->validate(
            ['unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999']],
            [],
            ['unit_cost' => 'coût d\'achat unitaire'],
        );

        $this->arrivalService->updateLotCost($batch, $validated['unit_cost'] ?? null, $request->user());

        return back()->with('success', "Coût d'achat du lot {$batch->lot_number} mis à jour.");
    }

    public function writeOff(Request $request, StockBatch $batch): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']], [], ['reason' => 'motif']);

        $this->stockService->writeOff($batch, $validated['reason'], $request->user());

        return back()->with('success', "Lot {$batch->lot_number} retiré du stock.");
    }
}
