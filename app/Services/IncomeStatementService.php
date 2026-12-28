<?php

namespace App\Services;

use App\Enums\CashEntryCategory;
use App\Enums\StockMovementType;
use App\Models\Arrival;
use App\Models\ArrivalExpense;
use App\Models\CashEntry;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Simplified profit and loss statement: sales − cost of goods sold − stock losses − arrival expenses
 * − operating expenses + other income. An expense tied to an arrival is one of the arrival expenses.
 * Owner contributions, withdrawals and opening balances are left out.
 */
class IncomeStatementService
{
    public function __construct(private SalesReportService $salesReport) {}

    /**
     * Statement of the whole business, or of a single arrival. Operating expenses and other income are tied
     * to no arrival, so the statement of an arrival leaves them out: its result is what it contributes to them.
     *
     * @return array{revenue: float, costOfGoodsSold: float, grossMargin: float, stockLosses: float, arrivalExpenses: float, operatingExpenses: Collection<int, array{category: CashEntryCategory, amount: float}>, totalOperatingExpenses: float, otherIncome: float, netResult: float}
     */
    public function forPeriod(CarbonInterface $from, CarbonInterface $to, ?Arrival $arrival = null): array
    {
        $revenue = $this->salesReport->revenue($from, $to, $arrival);
        $costOfGoodsSold = $this->salesReport->costOfGoodsSold($from, $to, $arrival);
        $stockLosses = $this->stockLosses($from, $to, $arrival);
        $arrivalExpenses = $this->arrivalExpenses($from, $to, $arrival);

        $entries = $arrival === null ? $this->cashEntryTotals($from, $to) : collect();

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
    public function stockLosses(CarbonInterface $from, CarbonInterface $to, ?Arrival $arrival = null): float
    {
        return (float) StockMovement::query()
            ->join('stock_batches', 'stock_batches.id', '=', 'stock_movements.stock_batch_id')
            ->whereIn('stock_movements.type', [StockMovementType::Expired, StockMovementType::Adjustment])
            ->whereBetween('stock_movements.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($arrival, fn (Builder $query, Arrival $arrival) => $query->where('stock_batches.arrival_id', $arrival->id))
            ->selectRaw('coalesce(-sum(stock_movements.quantity * coalesce(stock_batches.unit_cost, 0)), 0) as cost')
            ->value('cost');
    }

    /**
     * Charges of the arrivals, whether entered on their record or among the treasury expenses.
     */
    private function arrivalExpenses(CarbonInterface $from, CarbonInterface $to, ?Arrival $arrival): float
    {
        $period = [$from->toDateString(), $to->toDateString()];
        $ofArrival = fn (Builder $query, Arrival $arrival) => $query->whereBelongsTo($arrival);

        return (float) ArrivalExpense::query()->whereBetween('spent_at', $period)->when($arrival, $ofArrival)->sum('amount')
            + (float) CashEntry::query()->whereNotNull('arrival_id')->whereBetween('entry_date', $period)->when($arrival, $ofArrival)->sum('amount');
    }

    /**
     * Operations tied to no arrival.
     *
     * @return Collection<string, string|float> amount by category
     */
    private function cashEntryTotals(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return CashEntry::query()
            ->whereNull('arrival_id')
            ->whereBetween('entry_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('category, sum(amount) as total')
            ->groupBy('category')
            ->toBase()
            ->pluck('total', 'category');
    }
}
