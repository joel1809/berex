<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Arrival;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;

/**
 * Turnover, collections and profit figures for the dashboard.
 *
 * A sale counts on its sale date (ordered_at) once its goods have left the stock (validated or delivered).
 */
class SalesReportService
{
    /**
     * Turnover of the period, or only what the goods of one arrival brought in. An order can be served
     * from several arrivals: each one then counts the quantities taken out of its own lots, at the price of their line.
     */
    public function revenue(CarbonInterface $from, CarbonInterface $to, ?Arrival $arrival = null): float
    {
        if ($arrival !== null) {
            return (float) $this->soldGoods($from, $to, $arrival)
                ->join('order_items', function (JoinClause $join): void {
                    $join->on('order_items.order_id', '=', 'stock_movements.order_id')
                        ->on('order_items.product_id', '=', 'stock_movements.product_id');
                })
                ->selectRaw('coalesce(-sum(stock_movements.quantity * order_items.unit_price), 0) as revenue')
                ->value('revenue');
        }

        return (float) Order::query()
            ->billed()
            ->whereBetween('ordered_at', [$from->toDateString(), $to->toDateString()])
            ->sum('total_amount');
    }

    /**
     * Purchase cost of the goods sold over the period, taken from the lots they came out of.
     */
    public function costOfGoodsSold(CarbonInterface $from, CarbonInterface $to, ?Arrival $arrival = null): float
    {
        return (float) $this->soldGoods($from, $to, $arrival)
            ->selectRaw('coalesce(-sum(stock_movements.quantity * coalesce(stock_batches.unit_cost, 0)), 0) as cost')
            ->value('cost');
    }

    public function grossProfit(CarbonInterface $from, CarbonInterface $to): float
    {
        return $this->revenue($from, $to) - $this->costOfGoodsSold($from, $to);
    }

    /**
     * Money actually received over the period, deposits on orders not yet validated included
     * (the same amounts as in the treasury and the payments list).
     */
    public function collected(CarbonInterface $from, CarbonInterface $to): float
    {
        return (float) Payment::query()
            ->whereBetween('paid_at', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');
    }

    public function outstanding(): float
    {
        return (float) Order::query()
            ->unpaid()
            ->selectRaw('coalesce(sum(orders.total_amount - ('.Order::PAID_AMOUNT_SQL.')), 0) as due')
            ->value('due');
    }

    /**
     * Customers who still owe money, largest debt first.
     *
     * @return Collection<int, array{customer: Customer, due: float, orders: int, oldest: ?string}>
     */
    public function debtors(int $limit = 8): Collection
    {
        $rows = Order::query()
            ->unpaid()
            ->selectRaw('orders.customer_id, sum(orders.total_amount - ('.Order::PAID_AMOUNT_SQL.')) as due, count(*) as orders_count, min(orders.ordered_at) as oldest')
            ->groupBy('orders.customer_id')
            ->orderByDesc('due')
            ->limit($limit)
            ->get();

        $customers = Customer::query()->findMany($rows->pluck('customer_id'))->keyBy('id');

        return $rows
            ->filter(fn ($row): bool => $customers->has($row->customer_id))
            ->map(fn ($row): array => [
                'customer' => $customers[$row->customer_id],
                'due' => (float) $row->due,
                'orders' => (int) $row->orders_count,
                'oldest' => $row->oldest,
            ])
            ->values();
    }

    /**
     * Stock movements of the sales of the period, joined to their order and their lot; returns offset the exits.
     *
     * @return Builder<StockMovement>
     */
    private function soldGoods(CarbonInterface $from, CarbonInterface $to, ?Arrival $arrival): Builder
    {
        return StockMovement::query()
            ->join('orders', 'orders.id', '=', 'stock_movements.order_id')
            ->join('stock_batches', 'stock_batches.id', '=', 'stock_movements.stock_batch_id')
            ->whereIn('stock_movements.type', [StockMovementType::OrderExit, StockMovementType::OrderReturn])
            ->whereIn('orders.status', [OrderStatus::Validated, OrderStatus::Delivered])
            ->whereBetween('orders.ordered_at', [$from->toDateString(), $to->toDateString()])
            ->when($arrival, fn (Builder $query, Arrival $arrival) => $query->where('stock_batches.arrival_id', $arrival->id));
    }
}
