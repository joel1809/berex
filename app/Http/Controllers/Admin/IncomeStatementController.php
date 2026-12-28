<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AccountingPeriodRequest;
use App\Models\Arrival;
use App\Services\IncomeStatementService;
use Illuminate\View\View;

/**
 * Simplified profit and loss statement over a period, for the whole business or a single arrival.
 */
class IncomeStatementController extends Controller
{
    public function __invoke(AccountingPeriodRequest $request, IncomeStatementService $incomeStatement): View
    {
        $request->validate(['arrivage' => ['nullable', 'integer']]);
        $arrivals = Arrival::query()->orderByDesc('year')->orderByDesc('number')->get(['id', 'year', 'number']);
        $arrival = $request->filled('arrivage') ? $arrivals->findOrFail($request->integer('arrivage')) : null;

        return view('admin.accounting.income-statement', [
            'statement' => $incomeStatement->forPeriod($request->from(), $request->to(), $arrival),
            'arrival' => $arrival,
            'arrivals' => $arrivals,
            'from' => $request->from(),
            'to' => $request->to(),
        ]);
    }
}
