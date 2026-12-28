<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TreasuryAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\ArrivalExpenseRequest;
use App\Http\Requests\ArrivalRequest;
use App\Models\Arrival;
use App\Models\ArrivalExpense;
use App\Models\ExpenseType;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\ArrivalService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Supplier orders received in stock ("Commande 1 – 2027"), with their archive once sold out.
 */
class ArrivalController extends Controller
{
    public function __construct(private ArrivalService $arrivalService) {}

    public function index(Request $request): View
    {
        $showArchive = $request->query('vue') === 'archives';

        $arrivals = Arrival::query()
            ->with('supplier')
            ->withSum('batches', 'quantity_received')
            ->withSum('batches', 'quantity')
            ->withCount('batches')
            ->when($showArchive, fn ($query) => $query->archived()->latest('closed_at'), fn ($query) => $query->open()->latest('received_at'))
            ->when($request->query('annee'), fn ($query, $year) => $query->where('year', (int) $year))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.arrivals.index', [
            'arrivals' => $arrivals,
            'showArchive' => $showArchive,
            'years' => Arrival::query()->distinct()->orderByDesc('year')->pluck('year'),
            'counts' => [
                'open' => Arrival::query()->open()->count(),
                'archived' => Arrival::query()->archived()->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.arrivals.form', [
            'arrival' => new Arrival(['received_at' => today(), 'account' => TreasuryAccount::Bank]),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'reference', 'unit']),
            'expenseTypes' => ExpenseType::query()->chargeableToArrivals()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(ArrivalRequest $request): RedirectResponse
    {
        $arrival = $this->arrivalService->create($request->validated(), $request->user());
        $receivedCount = count($request->validated('items') ?? []);
        $expenseCount = count($request->validated('expenses') ?? []);
        $purchasePaid = (float) $arrival->supplierPayments()->sum('amount');

        $contents = implode(' et ', array_filter([
            $receivedCount > 0 ? "{$receivedCount} produit(s) reçu(s)" : null,
            $expenseCount > 0 ? "{$expenseCount} charge(s)" : null,
        ]));

        return redirect()->route('admin.arrivals.show', $arrival)->with('success', implode(' ', array_filter([
            $contents === '' ? "{$arrival->label} créée." : "{$arrival->label} créée avec {$contents}.",
            $purchasePaid > 0 ? 'Achat payé : '.Money::format($purchasePaid)." ({$arrival->account->label()})." : null,
            $receivedCount === 0 ? 'Ajoutez maintenant les produits reçus.' : null,
        ])));
    }

    public function show(Arrival $arrival): View
    {
        $arrival->load(['supplier', 'createdBy', 'batches.product', 'expenses.expenseType', 'supplierPayments.recordedBy']);

        return view('admin.arrivals.show', [
            'arrival' => $arrival,
            'summary' => $this->arrivalService->summary($arrival),
            'customerOrders' => $this->arrivalService->customerOrders($arrival),
            'expenseTypes' => ExpenseType::query()->chargeableToArrivals()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(Arrival $arrival): View
    {
        return view('admin.arrivals.form', [
            'arrival' => $arrival,
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(ArrivalRequest $request, Arrival $arrival): RedirectResponse
    {
        $this->arrivalService->update($arrival, $request->validated(), $request->user());

        return redirect()->route('admin.arrivals.show', $arrival)->with('success', 'Arrivage mis à jour.');
    }

    public function destroy(Arrival $arrival): RedirectResponse
    {
        $this->arrivalService->delete($arrival);

        return redirect()->route('admin.arrivals.index')->with('success', "{$arrival->label} supprimée.");
    }

    public function storeExpense(ArrivalExpenseRequest $request, Arrival $arrival): RedirectResponse
    {
        $this->arrivalService->addExpenses($arrival, [$request->validated()]);

        return back()->with('success', 'Charge ajoutée.');
    }

    public function destroyExpense(Arrival $arrival, ArrivalExpense $expense): RedirectResponse
    {
        $expense->delete();

        return back()->with('success', 'Charge supprimée.');
    }
}
