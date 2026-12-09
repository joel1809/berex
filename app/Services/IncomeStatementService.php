<?php

namespace App\Services;

use App\Enums\CashEntryCategory;
use App\Enums\StockMovementType;
use App\Models\ArrivalExpense;
use App\Models\CashEntry;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Simplified profit and loss statement: sales − cost of goods sold − stock losses − arrival expenses
 * − operating expenses + other income. Owner contributions, withdrawals and opening balances are left out.
 */
class IncomeStatementService
{
    public function __construct(private SalesReportService $salesReport) {}

    /**
     * @return array{revenue: float, costOfGoodsSold: float, grossMargin: float, stockLosses: float, arrivalExpenses: float, operatingExpenses: Collection<int, array{category: CashEntryCategory, amount: float}>, totalOperatingExpenses: float, otherIncome: float, netResult: float}
     */
    public function forPeriod(CarbonInterface $from, CarbonInterface $to): array
    {
        $revenue = $this->salesReport->revenue($from, $to);
        $costOfGoodsSold = $this->salesReport->costOfGoodsSold($from, $to);
        $stockLosses = $this->stockLosses($from, $to);
        $arrivalExpenses = (float) ArrivalExpense::query()->whereBetween('spent_at', [$from->toDateString(), $to->toDateString()])->sum('amount');

        $entries = CashEntry::query()
            ->whereBetween('entry_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('category, sum(amount) as total')
            ->groupBy('category')
            ->toBase()
            ->pluck('total', 'category');

        $operatingExpenses = collect(CashEntryCategory::expenses())
            ->filter(fn (CashEntryCategory $category): bool => $category->affectsProfit() && isset($entries[$category->value]))
            ->map(fn (CashEntryCategory $category): array => ['category' => $category, 'amount' => (float) $entries[$category->value]])
            ->sortByDesc('amount')
            ->values();

        $totalOperatingExpenses = (float) $operatingExpenses->sum('amount');
        $otherIncome = (float) ($entries[CashEntryCategory::OtherIncome->value] ?? 0);
        $grossMargin = $revenue - $costOfGoodsSold;

        return [
            'revenue' => $revenue,
            'costOfGoodsSold' => $costOfGoodsSold,
            'grossMargin' => $grossMargin,
            'stockLosses' => $stockLosses,
            'arrivalExpenses' => $arrivalExpenses,
            'operatingExpenses' => $operatingExpenses,
            'totalOperatingExpenses' => $totalOperatingExpenses,
            'otherIncome' => $otherIncome,
            'netResult' => $grossMargin - $stockLosses - $arrivalExpenses - $totalOperatingExpenses + $otherIncome,
        ];
    }

    /**
     * Purchase cost of the goods written off (expired, damaged) or corrected at inventory, net of positive corrections.
     */
    public function stockLosses(CarbonInterface $from, CarbonInterface $to): float
    {
        return (float) StockMovement::query()
            ->join('stock_batches', 'stock_batches.id', '=', 'stock_movements.stock_batch_id')
            ->whereIn('stock_movements.type', [StockMovementType::Expired, StockMovementType::Adjustment])
            ->whereBetween('stock_movements.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('coalesce(-sum(stock_movements.quantity * coalesce(stock_batches.unit_cost, 0)), 0) as cost')
            ->value('cost');
    }
}
