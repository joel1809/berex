<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TreasuryAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\CashTransferRequest;
use App\Models\CashTransfer;
use App\Services\TreasuryService;
use Illuminate\Http\RedirectResponse;

/**
 * Money moved between the company's own accounts.
 */
class CashTransferController extends Controller
{
    public function store(CashTransferRequest $request, TreasuryService $treasury): RedirectResponse
    {
        $data = $request->validated();
        $treasury->withoutOverdraft(
            [[TreasuryAccount::from($data['from_account']), $data['transferred_at']]],
            fn (): CashTransfer => CashTransfer::create([...$data, 'recorded_by' => $request->user()->id]),
        );

        return back()->with('success', 'Virement enregistré.');
    }

    public function destroy(CashTransfer $transfer, TreasuryService $treasury): RedirectResponse
    {
        $treasury->withoutOverdraft([[$transfer->to_account, $transfer->transferred_at]], fn (): ?bool => $transfer->delete());

        return back()->with('success', 'Virement supprimé.');
    }
}
