<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupplierPayment;
use App\Services\SupplierAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Payments made to suppliers: arrivals are paid automatically, there is no supplier debt to follow.
 */
class SupplierPaymentController extends Controller
{
    public function __construct(private SupplierAccountService $supplierAccounts) {}

    public function index(): View
    {
        return view('admin.accounting.suppliers', [
            'totals' => $this->supplierAccounts->totalsBySupplier(),
            'unsettledArrivals' => $this->supplierAccounts->unsettledArrivals(),
            'payments' => SupplierPayment::query()->with(['supplier', 'arrival', 'recordedBy'])->latest('paid_at')->latest('id')->paginate(15),
        ]);
    }

    public function destroy(Request $request, SupplierPayment $payment): RedirectResponse
    {
        $this->supplierAccounts->deletePayment($payment, $request->user());

        return back()->with('success', 'Paiement fournisseur supprimé.');
    }
}
