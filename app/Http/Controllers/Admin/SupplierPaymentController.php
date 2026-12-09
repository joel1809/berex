<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TreasuryAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierPaymentRequest;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\SupplierAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Supplier debts: purchases received minus payments made.
 */
class SupplierPaymentController extends Controller
{
    public function __construct(private SupplierAccountService $supplierAccounts) {}

    public function index(): View
    {
        $balances = $this->supplierAccounts->balances();

        return view('admin.accounting.suppliers', [
            'balances' => $balances,
            'totalDue' => (float) $balances->where('due', '>', 0)->sum('due'),
            'payments' => SupplierPayment::query()->with(['supplier', 'arrival', 'recordedBy'])->latest('paid_at')->latest('id')->paginate(15),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
            'accounts' => TreasuryAccount::options(),
        ]);
    }

    public function store(SupplierPaymentRequest $request): RedirectResponse
    {
        $this->supplierAccounts->recordPayment($request->validated(), $request->user());

        return back()->with('success', 'Paiement fournisseur enregistré.');
    }

    public function destroy(SupplierPayment $payment): RedirectResponse
    {
        $payment->delete();

        return back()->with('success', 'Paiement fournisseur supprimé.');
    }
}
