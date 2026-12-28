<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Arrival;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    public function index(Request $request): View
    {
        $request->validate(['status' => ['nullable', Rule::enum(OrderStatus::class)]]);

        return view('admin.orders.index', [
            'orders' => Order::query()
                ->with(['customer', 'contact'])
                ->withSum('payments', 'amount')
                ->withCount('items')
                ->search($request->query('q'))
                ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
                ->when($request->query('customer'), fn ($query, $customerId) => $query->where('customer_id', $customerId))
                ->when($request->query('payment') === 'unpaid', fn ($query) => $query->unpaid())
                ->latest('ordered_at')
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'statuses' => OrderStatus::cases(),
            'counts' => Order::query()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.orders.create', [
            'order' => new Order(['ordered_at' => today()]),
            'customers' => $this->orderableCustomers(),
            'products' => Product::query()->active()->orderBy('name')->get(),
            'arrivals' => $this->arrivalChoices(),
            'sellableStock' => $this->sellableStock(),
            'selectedCustomerId' => $request->integer('customer') ?: null,
            'initialLines' => [],
            'frozenPrices' => [],
        ]);
    }

    public function edit(Order $order): View|RedirectResponse
    {
        $order->load(['items', 'payments']);

        if (! $order->isEditable()) {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'Une commande annulée ne peut plus être modifiée.');
        }

        $orderedProductIds = $order->items->pluck('product_id');

        return view('admin.orders.create', [
            'order' => $order,
            'customers' => $this->orderableCustomers($order->customer_id, $order->contact_id),
            'products' => Product::query()->where(fn ($query) => $query->active()->orWhereIn('id', $orderedProductIds))->orderBy('name')->get(),
            'arrivals' => $this->arrivalChoices($order),
            'sellableStock' => $this->sellableStock($order),
            'selectedCustomerId' => $order->customer_id,
            'initialLines' => $order->items->map(fn ($item): array => ['product_id' => $item->product_id, 'quantity' => $item->quantity, 'arrival_id' => $item->arrival_id])->all(),
            'frozenPrices' => $order->items->pluck('unit_price', 'product_id')->all(),
        ]);
    }

    public function update(StoreOrderRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        $customer = Customer::findOrFail($data['customer_id']);
        $contact = isset($data['contact_id']) ? CustomerContact::find($data['contact_id']) : null;

        $this->orderService->update($order, $customer, $contact, $data['items'], $data, $request->user());

        $message = $order->hasLeftStock()
            ? 'Commande corrigée : le stock sorti correspond aux quantités de la commande.'
            : 'Commande corrigée.';

        return redirect()->route('admin.orders.show', $order)->with('success', $message);
    }

    public function destroy(Request $request, Order $order): RedirectResponse
    {
        $this->orderService->delete($order, $request->user());

        return redirect()->route('admin.orders.index')
            ->with('success', "Commande {$order->reference} supprimée. Le stock éventuellement sorti a été réintégré.");
    }

    /**
     * Active customers with their active requesters, plus those already set on the order being corrected
     * even if disabled since.
     *
     * @return Collection<int, Customer>
     */
    private function orderableCustomers(?int $currentCustomerId = null, ?int $currentContactId = null): Collection
    {
        return Customer::query()
            ->where(fn ($query) => $query->where('is_active', true)->when($currentCustomerId, fn ($inner) => $inner->orWhere('id', $currentCustomerId)))
            ->with(['contacts' => fn ($query) => $query
                ->where(fn ($contact) => $contact->where('is_active', true)->when($currentContactId, fn ($inner) => $inner->orWhere('id', $currentContactId)))
                ->orderBy('name')])
            ->orderBy('name')
            ->get();
    }

    /**
     * Quantity each product can still supply to the order: its stock in lots that are not expired,
     * plus what the order being corrected already took (put back on correction).
     *
     * @return array<int, int> keyed by product id
     */
    private function sellableStock(?Order $correctedOrder = null): array
    {
        $available = StockBatch::query()
            ->sellable()
            ->groupBy('product_id')
            ->selectRaw('product_id, sum(quantity) as quantity')
            ->pluck('quantity', 'product_id');

        $takenByOrder = $correctedOrder === null ? collect() : $correctedOrder->stockMovements()
            ->whereIn('type', [StockMovementType::OrderExit, StockMovementType::OrderReturn])
            ->groupBy('product_id')
            ->selectRaw('product_id, -sum(quantity) as quantity')
            ->pluck('quantity', 'product_id');

        return $available->keys()->merge($takenByOrder->keys())->unique()
            ->mapWithKeys(fn ($productId): array => [(int) $productId => max(0, (int) ($available[$productId] ?? 0) + (int) ($takenByOrder[$productId] ?? 0))])
            ->all();
    }

    /**
     * Arrivals a line can be served from, each with the quantity it can still supply by product id:
     * its sellable stock, plus what the order being corrected already took from it (put back on correction).
     *
     * @return SupportCollection<int, array{arrival: Arrival, stock: array<int, int>}>
     */
    private function arrivalChoices(?Order $correctedOrder = null): SupportCollection
    {
        $available = StockBatch::query()
            ->sellable()
            ->whereNotNull('arrival_id')
            ->groupBy('arrival_id', 'product_id')
            ->selectRaw('arrival_id, product_id, sum(quantity) as quantity')
            ->get();

        $takenByOrder = $correctedOrder === null ? collect() : StockMovement::query()
            ->join('stock_batches', 'stock_batches.id', '=', 'stock_movements.stock_batch_id')
            ->where('stock_movements.order_id', $correctedOrder->id)
            ->whereNotNull('stock_batches.arrival_id')
            ->whereIn('stock_movements.type', [StockMovementType::OrderExit, StockMovementType::OrderReturn])
            ->groupBy('stock_batches.arrival_id', 'stock_movements.product_id')
            ->selectRaw('stock_batches.arrival_id, stock_movements.product_id, -sum(stock_movements.quantity) as quantity')
            ->get();

        $keptLines = $correctedOrder?->items->whereNotNull('arrival_id')
            ->map(fn ($item) => (object) ['arrival_id' => $item->arrival_id, 'product_id' => $item->product_id, 'quantity' => 0]) ?? collect();

        $stockByArrival = $available->toBase()->concat($takenByOrder)->concat($keptLines)
            ->groupBy('arrival_id')
            ->map(fn ($rows): array => $rows->groupBy('product_id')->map(fn ($productRows): int => max(0, (int) $productRows->sum('quantity')))->all());

        return Arrival::query()
            ->whereKey($stockByArrival->keys()->all())
            ->orderBy('year')
            ->orderBy('number')
            ->get()
            ->map(fn (Arrival $arrival): array => ['arrival' => $arrival, 'stock' => $stockByArrival->get($arrival->id, [])]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $customer = Customer::findOrFail($data['customer_id']);
        $contact = isset($data['contact_id']) ? CustomerContact::find($data['contact_id']) : null;

        $order = $this->orderService->create($customer, $contact, $request->user(), $data['items'], $data);

        return redirect()->route('admin.orders.show', $order)->with('success', "Commande {$order->reference} créée.");
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'contact', 'createdBy', 'validatedBy', 'items.product', 'items.arrival', 'payments.recordedBy', 'stockMovements.batch.arrival'])
            ->loadSum('payments', 'amount');

        return view('admin.orders.show', [
            'order' => $order,
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }

    public function validateOrder(Request $request, Order $order): RedirectResponse
    {
        $this->orderService->validate($order, $request->user());

        return back()->with('success', 'Commande validée : les quantités ont été sorties du stock (lots les plus proches de la péremption en premier).');
    }

    public function deliver(Order $order): RedirectResponse
    {
        $this->orderService->deliver($order);

        return back()->with('success', 'Commande marquée comme livrée.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->orderService->cancel($order, $request->user());

        return back()->with('success', 'Commande annulée. Le stock éventuellement sorti a été réintégré.');
    }

    public function invoice(Order $order): View
    {
        return view('orders.invoice', [
            'order' => $order->load(['customer', 'contact', 'items.product', 'payments'])->loadSum('payments', 'amount'),
        ]);
    }
}
