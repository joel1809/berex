<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Arrival;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ArrivalService
{
    public function __construct(private StockService $stockService) {}

    /**
     * Open a new supplier order, numbered from 1 each year ("Commande 3 – 2027"), and put the products
     * it brought in stock: each line becomes a lot of the arrival, received on the arrival date.
     *
     * @param  array{supplier_id?: ?int, ordered_at?: ?string, received_at: string, notes?: ?string, items?: ?array<int, array{product_id: int, lot_number: string, quantity: int, expires_at?: ?string, unit_cost?: ?float}>}  $data
     */
    public function create(array $data, ?User $user): Arrival
    {
        return DB::transaction(function () use ($data, $user): Arrival {
            $year = (int) Carbon::parse($data['received_at'])->format('Y');
            $lastNumber = (int) Arrival::query()->where('year', $year)->lockForUpdate()->max('number');

            $arrival = Arrival::create([
                'year' => $year,
                'number' => $lastNumber + 1,
                'supplier_id' => $data['supplier_id'] ?? null,
                'ordered_at' => $data['ordered_at'] ?? null,
                'received_at' => $data['received_at'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $user?->id,
            ]);

            $items = $data['items'] ?? [];
            $products = Product::query()->findMany(array_column($items, 'product_id'))->keyBy('id');

            foreach ($items as $item) {
                $this->stockService->receive($products[$item['product_id']], [
                    ...$item,
                    'arrival_id' => $arrival->id,
                    'received_at' => $data['received_at'],
                    'reason' => "Réception {$arrival->label}",
                ], $user);
            }

            return $arrival;
        });
    }

    /**
     * Update an arrival; its lots and the payments made for it follow a change of supplier
     * so that the supplier accounts stay right. An arrival moved to another year takes the next number
     * of that year, since arrivals are numbered from 1 each year.
     *
     * @param  array{supplier_id?: ?int, ordered_at?: ?string, received_at: string, notes?: ?string}  $data
     */
    public function update(Arrival $arrival, array $data): Arrival
    {
        return DB::transaction(function () use ($arrival, $data): Arrival {
            $year = (int) Carbon::parse($data['received_at'])->format('Y');

            if ($year !== $arrival->year) {
                $data['year'] = $year;
                $data['number'] = (int) Arrival::query()->where('year', $year)->lockForUpdate()->max('number') + 1;
            }

            $arrival->update($data);

            if (! $arrival->wasChanged('supplier_id')) {
                return $arrival;
            }

            if ($arrival->supplier_id === null && $arrival->supplierPayments()->exists()) {
                throw new BusinessRuleException('Cet arrivage a déjà été payé à son fournisseur : choisissez un autre fournisseur au lieu de le retirer.');
            }

            $arrival->batches()->update(['supplier_id' => $arrival->supplier_id]);
            $arrival->supplierPayments()->update(['supplier_id' => $arrival->supplier_id]);

            return $arrival;
        });
    }

    /**
     * Only an arrival with nothing recorded on it yet can be deleted; otherwise its history must be kept.
     * Deleting it would also erase its expenses and detach its supplier payments from the treasury records.
     */
    public function delete(Arrival $arrival): void
    {
        if ($arrival->batches()->exists()) {
            throw new BusinessRuleException('Cet arrivage contient déjà des produits réceptionnés : il ne peut pas être supprimé.');
        }

        if ($arrival->expenses()->exists() || $arrival->supplierPayments()->exists()) {
            throw new BusinessRuleException('Cet arrivage a des dépenses ou des paiements fournisseur enregistrés : il ne peut pas être supprimé.');
        }

        $arrival->delete();
    }

    /**
     * Figures shown on the arrival record: what came in, what was sold, for how much, and what it cost.
     *
     * Sold quantities and revenue are net of returns (cancelled or corrected sales).
     *
     * @return array{lines: Collection<int, array{batch: StockBatch, sold: int, lost: int, revenue: float, cost: float}>, received: int, remaining: int, sold: int, lost: int, revenue: float, purchaseCost: float, supplierPaid: float, supplierDue: float, soldCost: float, expenses: float, totalCost: float, grossMargin: float, profit: float}
     */
    public function summary(Arrival $arrival): array
    {
        $arrival->loadMissing(['batches.product', 'expenses', 'supplierPayments']);

        $sales = StockMovement::query()
            ->join('stock_batches', 'stock_batches.id', '=', 'stock_movements.stock_batch_id')
            ->leftJoin('order_items', function ($join): void {
                $join->on('order_items.order_id', '=', 'stock_movements.order_id')
                    ->on('order_items.product_id', '=', 'stock_movements.product_id');
            })
            ->where('stock_batches.arrival_id', $arrival->id)
            ->whereIn('stock_movements.type', [StockMovementType::OrderExit, StockMovementType::OrderReturn])
            ->groupBy('stock_movements.stock_batch_id')
            ->selectRaw('stock_movements.stock_batch_id, -sum(stock_movements.quantity) as sold, -sum(stock_movements.quantity * coalesce(order_items.unit_price, 0)) as revenue')
            ->get()
            ->keyBy('stock_batch_id');

        $losses = StockMovement::query()
            ->whereIn('stock_batch_id', $arrival->batches->modelKeys())
            ->whereIn('type', [StockMovementType::Expired, StockMovementType::Adjustment])
            ->groupBy('stock_batch_id')
            ->selectRaw('stock_batch_id, -sum(quantity) as lost')
            ->pluck('lost', 'stock_batch_id');

        $lines = $arrival->batches->map(function ($batch) use ($sales, $losses): array {
            $sold = (int) ($sales[$batch->id]->sold ?? 0);

            return [
                'batch' => $batch,
                'sold' => $sold,
                'lost' => (int) ($losses[$batch->id] ?? 0),
                'revenue' => (float) ($sales[$batch->id]->revenue ?? 0),
                'cost' => $sold * (float) $batch->unit_cost,
            ];
        });

        $purchaseCost = (float) $arrival->batches->sum(fn ($batch): float => $batch->quantity_received * (float) $batch->unit_cost);
        $expenses = (float) $arrival->expenses->sum('amount');
        $supplierPaid = (float) $arrival->supplierPayments->sum('amount');
        $revenue = (float) $lines->sum('revenue');
        $soldCost = (float) $lines->sum('cost');

        return [
            'lines' => $lines,
            'received' => (int) $arrival->batches->sum('quantity_received'),
            'remaining' => (int) $arrival->batches->sum('quantity'),
            'sold' => (int) $lines->sum('sold'),
            'lost' => (int) $lines->sum('lost'),
            'revenue' => $revenue,
            'purchaseCost' => $purchaseCost,
            'supplierPaid' => $supplierPaid,
            'supplierDue' => $purchaseCost - $supplierPaid,
            'soldCost' => $soldCost,
            'expenses' => $expenses,
            'totalCost' => $purchaseCost + $expenses,
            'grossMargin' => $revenue - $soldCost,
            'profit' => $revenue - $purchaseCost - $expenses,
        ];
    }

    /**
     * Customer orders served from this arrival (goods still out of its lots, net of returns),
     * followed by pending orders with a line reserved on it. Most recent sale first.
     *
     * @return Collection<int, array{order: Order, quantity: int}>
     */
    public function customerOrders(Arrival $arrival): Collection
    {
        $servedQuantities = StockMovement::query()
            ->join('stock_batches', 'stock_batches.id', '=', 'stock_movements.stock_batch_id')
            ->where('stock_batches.arrival_id', $arrival->id)
            ->whereNotNull('stock_movements.order_id')
            ->whereIn('stock_movements.type', [StockMovementType::OrderExit, StockMovementType::OrderReturn])
            ->groupBy('stock_movements.order_id')
            ->havingRaw('-sum(stock_movements.quantity) > 0')
            ->selectRaw('stock_movements.order_id, -sum(stock_movements.quantity) as quantity')
            ->pluck('quantity', 'order_id');

        $reservedQuantities = Order::query()
            ->where('orders.status', OrderStatus::Pending)
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->where('order_items.arrival_id', $arrival->id)
            ->groupBy('orders.id')
            ->selectRaw('orders.id as order_id, sum(order_items.quantity) as quantity')
            ->pluck('quantity', 'order_id');

        $quantities = $servedQuantities->union($reservedQuantities);

        return Order::query()
            ->with(['customer', 'contact'])
            ->whereKey($quantities->keys()->all())
            ->latest('ordered_at')
            ->latest('id')
            ->get()
            ->map(fn (Order $order): array => ['order' => $order, 'quantity' => (int) $quantities[$order->id]]);
    }
}
