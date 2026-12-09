<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CashTransferRequest;
use App\Models\CashTransfer;
use Illuminate\Http\RedirectResponse;

/**
 * Money moved between the company's own accounts.
 */
class CashTransferController extends Controller
{
    public function store(CashTransferRequest $request): RedirectResponse
    {
        CashTransfer::create([...$request->validated(), 'recorded_by' => $request->user()->id]);

        return back()->with('success', 'Virement enregistré.');
    }

    public function destroy(CashTransfer $transfer): RedirectResponse
    {
        $transfer->delete();

        return back()->with('success', 'Virement supprimé.');
    }
}
