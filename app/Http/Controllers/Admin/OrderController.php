<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                ->with('error', 'Cette commande ne peut plus être modifiée : elle est annulée ou un paiement a déjà été enregistré.');
        }

        $orderedProductIds = $order->items->pluck('product_id');

        return view('admin.orders.create', [
            'order' => $order,
            'customers' => $this->orderableCustomers($order->customer_id),
            'products' => Product::query()->where(fn ($query) => $query->active()->orWhereIn('id', $orderedProductIds))->orderBy('name')->get(),
            'selectedCustomerId' => $order->customer_id,
            'initialLines' => $order->items->map(fn ($item): array => ['product_id' => $item->product_id, 'quantity' => $item->quantity])->all(),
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
            ? 'Commande corrigée : le stock a été réajusté selon les nouvelles quantités.'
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
     * Active customers, plus the order's own customer when correcting an existing order.
     *
     * @return Collection<int, Customer>
     */
    private function orderableCustomers(?int $currentCustomerId = null): Collection
    {
        return Customer::query()
            ->where(fn ($query) => $query->where('is_active', true)->when($currentCustomerId, fn ($inner) => $inner->orWhere('id', $currentCustomerId)))
            ->with(['contacts' => fn ($query) => $query->where('is_active', true)->orderBy('name')])
            ->orderBy('name')
            ->get();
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
        $order->load(['customer', 'contact', 'createdBy', 'validatedBy', 'items.product', 'payments.recordedBy', 'stockMovements.batch.arrival'])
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
