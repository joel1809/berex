<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AccountingPeriodRequest;
use App\Services\IncomeStatementService;
use Illuminate\View\View;

/**
 * Simplified profit and loss statement over a period.
 */
class IncomeStatementController extends Controller
{
    public function __invoke(AccountingPeriodRequest $request, IncomeStatementService $incomeStatement): View
    {
        return view('admin.accounting.income-statement', [
            'statement' => $incomeStatement->forPeriod($request->from(), $request->to()),
            'from' => $request->from(),
            'to' => $request->to(),
        ]);
    }
}
