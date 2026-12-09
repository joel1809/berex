<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TreasuryAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\AccountingPeriodRequest;
use App\Services\TreasuryService;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Account balances and the journal of every money movement over a period.
 */
class TreasuryController extends Controller
{
    public function __invoke(AccountingPeriodRequest $request, TreasuryService $treasury): View
    {
        $request->validate(['compte' => ['nullable', Rule::enum(TreasuryAccount::class)]]);
        $account = TreasuryAccount::tryFrom((string) $request->query('compte'));

        return view('admin.accounting.treasury', [
            'balances' => $treasury->balances(),
            'journal' => $treasury->journal($request->from(), $request->to(), $account),
            'account' => $account,
            'accounts' => TreasuryAccount::cases(),
            'from' => $request->from(),
            'to' => $request->to(),
        ]);
    }
}
