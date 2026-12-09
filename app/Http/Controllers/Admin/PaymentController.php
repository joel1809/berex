<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['method' => ['nullable', Rule::enum(PaymentMethod::class)]]);

        $payments = Payment::query()
            ->with(['order.customer', 'recordedBy'])
            ->when($request->query('method'), fn ($query, $method) => $query->where('method', $method))
            ->when($request->query('q'), fn ($query, $term) => $query->whereHas('order', fn ($order) => $order->search($term)))
            ->latest('paid_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'methods' => PaymentMethod::cases(),
            'monthTotal' => (float) Payment::query()->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
        ]);
    }

    public function store(PaymentRequest $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $orderService->recordPayment($order, $request->validated(), $request->user());

        return back()->with('success', 'Paiement enregistré.');
    }
}
