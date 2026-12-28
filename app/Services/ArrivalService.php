<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Enums\TreasuryAccount;
use App\Exceptions\BusinessRuleException;
use App\Models\Arrival;
use App\Models\ArrivalExpense;
use App\Models\CashEntry;
use App\Models\ExpenseType;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ArrivalService
{
    public function __construct(private StockService $stockService, private TreasuryService $treasury, private SupplierAccountService $supplierAccounts) {}

    /**
     * Open a new supplier order, numbered from 1 each year ("Commande 3 – 2027"), and put the products
     * it brought in stock: each line becomes a lot of the arrival, received on the arrival date.
     * The purchase and the charges are paid at once: nothing is created if an account lacks the money.
     *
     * @param  array{supplier_id?: ?int, account: string, ordered_at?: ?string, received_at: string, notes?: ?string, items?: ?array<int, array{product_id: int, lot_number: string, quantity: int, expires_at?: ?string, unit_cost?: ?float}>, expenses?: ?array<int, array{expense_type_id: int, label?: ?string, amount: float, account: string, spent_at: string}>}  $data
     */
    public function create(array $data, ?User $user): Arrival
    {
        return DB::transaction(function () use ($data, $user): Arrival {
            $items = $data['items'] ?? [];
            $this->treasury->lock();
            $this->stockService->lockProducts(array_column($items, 'product_id'));
            $year = (int) Carbon::parse($data['received_at'])->format('Y');
            $lastNumber = (int) Arrival::query()->where('year', $year)->lockForUpdate()->max('number');

            $arrival = Arrival::create([
                'year' => $year,
                'number' => $lastNumber + 1,
                'supplier_id' => $data['supplier_id'] ?? null,
                'account' => $data['account'],
                'ordered_at' => $data['ordered_at'] ?? null,
                'received_at' => $data['received_at'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $user?->id,
            ]);

            $products = Product::query()->findMany(array_column($items, 'product_id'))->keyBy('id');

            foreach ($items as $item) {
                $this->stockService->receive($products[$item['product_id']], [
                    ...$item,
                    'arrival_id' => $arrival->id,
                    'received_at' => $data['received_at'],
                    'reason' => "Réception {$arrival->label}",
                ], $user);
            }

            $this->supplierAccounts->settle($arrival, $user);
            $this->addExpenses($arrival, $data['expenses'] ?? []);

            return $arrival;
        });
    }

    /**
     * Record charges of the arrival (transport, taxes...), paid from the treasury accounts.
     * A charge without a label takes the name of its type.
     *
     * @param  array<int, array{expense_type_id: int, label?: ?string, amount: float, account: string, spent_at: string}>  $expenses
     */
    public function addExpenses(Arrival $arrival, array $expenses): void
    {
        if ($expenses === []) {
            return;
        }

        $typeNames = ExpenseType::query()->findMany(array_column($expenses, 'expense_type_id'))->pluck('name', 'id');

        $this->treasury->withoutOverdraft(
            array_map(fn (array $expense): array => [TreasuryAccount::from($expense['account']), $expense['spent_at']], $expenses),
            fn () => $arrival->expenses()->createMany(array_map(
                fn (array $expense): array => [...$expense, 'label' => $expense['label'] ?? $typeNames[$expense['expense_type_id']]],
                $expenses,
            )),
        );
    }

    /**
     * Receive a lot, in an arrival or not. The purchase cost of an arrival is paid at once;
     * a lot outside any arrival (such as the stock already held) moves no money.
     *
     * @param  array{lot_number: string, quantity: int, expires_at?: ?string, arrival_id?: ?int, supplier_id?: ?int, unit_cost?: ?float, received_at?: ?string, reason?: ?string}  $data
     */
    public function receiveLot(Product $product, array $data, ?User $user): StockBatch
    {
        return DB::transaction(function () use ($product, $data, $user): StockBatch {
            $this->treasury->lock();
            $batch = $this->stockService->receive($product, $data, $user);

            if ($batch->arrival !== null) {
                $this->supplierAccounts->settle($batch->arrival, $user);
            }

            return $batch;
        });
    }

    /**
     * Correct the purchase cost of a lot already received; the payment of its arrival follows.
     */
    public function updateLotCost(StockBatch $batch, float|string|null $unitCost, ?User $user): void
    {
        DB::transaction(function () use ($batch, $unitCost, $user): void {
            $this->treasury->lock();
            $this->stockService->lockProducts([$batch->product_id]);
            $batch->update(['unit_cost' => $unitCost]);

            if ($batch->arrival !== null) {
                $this->supplierAccounts->settle($batch->arrival, $user);
            }
        });
    }

    /**
     * Update an arrival; its lots and the payments made for it follow a change of supplier, and its automatic payment
     * follows a change of account or arrival date. The lots received on the arrival date follow its correction too;
     * those received on another day keep their own date. An arrival moved to another year takes the next number
     * of that year, since arrivals are numbered from 1 each year.
     *
     * @param  array{supplier_id?: ?int, account: string, ordered_at?: ?string, received_at: string, notes?: ?string}  $data
     */
    public function update(Arrival $arrival, array $data, ?User $user): Arrival
    {
        return DB::transaction(function () use ($arrival, $data, $user): Arrival {
            $this->treasury->lock();
            $year = (int) Carbon::parse($data['received_at'])->format('Y');

            if ($year !== $arrival->year) {
                $data['year'] = $year;
                $data['number'] = (int) Arrival::query()->where('year', $year)->lockForUpdate()->max('number') + 1;
            }

            $previousReceivedAt = $arrival->received_at;
            $arrival->update($data);

            if ($arrival->wasChanged('received_at')) {
                $arrival->batches()->whereDate('received_at', $previousReceivedAt)->update(['received_at' => $arrival->received_at]);
            }

            if ($arrival->wasChanged('supplier_id')) {
                if ($arrival->supplier_id === null && $arrival->supplierPayments()->exists()) {
                    throw new BusinessRuleException('Cet arrivage a déjà été payé à son fournisseur : choisissez un autre fournisseur au lieu de le retirer.');
                }

                $arrival->batches()->update(['supplier_id' => $arrival->supplier_id]);
                $arrival->supplierPayments()->update(['supplier_id' => $arrival->supplier_id]);
            }

            $this->supplierAccounts->settle($arrival, $user);

            return $arrival;
        });
    }

    /**
     * Only an arrival with nothing recorded on it yet can be deleted; otherwise its history must be kept.
     * Deleting it would also erase its expenses and detach its supplier payments from the treasury records.
     * The treasury lock keeps a lot or a charge entered at the same moment from slipping in after the checks.
     */
    public function delete(Arrival $arrival): void
    {
        DB::transaction(function () use ($arrival): void {
            $this->treasury->lock();

            if ($arrival->batches()->exists()) {
                throw new BusinessRuleException('Cet arrivage contient déjà des produits réceptionnés : il ne peut pas être supprimé.');
            }

            if ($arrival->expenses()->exists() || $arrival->cashEntries()->exists() || $arrival->supplierPayments()->exists()) {
                throw new BusinessRuleException('Cet arrivage a des charges ou des paiements fournisseur enregistrés : il ne peut pas être supprimé.');
            }

            $arrival->delete();
        });
    }

    /**
     * Figures shown on the arrival record: what came in, what was sold, for how much, and what it cost.
     *
     * Sold quantities and revenue are net of returns (cancelled or corrected sales).
     *
     * @return array{lines: Collection<int, array{batch: StockBatch, sold: int, lost: int, revenue: float, cost: float}>, charges: Collection<int, array{date: CarbonInterface, type: string, detail: ?string, account: TreasuryAccount, amount: float, source: ArrivalExpense|CashEntry}>, received: int, remaining: int, sold: int, lost: int, revenue: float, purchaseCost: float, supplierPaid: float, supplierDue: float, soldCost: float, expenses: float, totalCost: float, grossMargin: float, profit: float}
     */
    public function summary(Arrival $arrival): array
    {
        $arrival->loadMissing(['batches.product', 'supplierPayments']);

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
        $charges = $this->charges($arrival);
        $expenses = (float) $charges->sum('amount');
        $supplierPaid = (float) $arrival->supplierPayments->sum('amount');
        $revenue = (float) $lines->sum('revenue');
        $soldCost = (float) $lines->sum('cost');

        return [
            'lines' => $lines,
            'charges' => $charges,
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
     * Every charge of the arrival, oldest first: those entered on its record and the treasury expenses tied to it.
     *
     * @return Collection<int, array{date: CarbonInterface, type: string, detail: ?string, account: TreasuryAccount, amount: float, source: ArrivalExpense|CashEntry}>
     */
    private function charges(Arrival $arrival): Collection
    {
        $arrival->loadMissing(['expenses.expenseType', 'cashEntries.expenseType']);
        $charge = fn (ArrivalExpense|CashEntry $source, CarbonInterface $date, string $type): array => [
            'date' => $date,
            'type' => $type,
            'detail' => $source->label !== $type ? $source->label : null,
            'account' => $source->account,
            'amount' => (float) $source->amount,
            'source' => $source,
        ];

        return collect()
            ->concat($arrival->expenses->map(fn (ArrivalExpense $expense): array => $charge($expense, $expense->spent_at, $expense->expenseType?->name ?? $expense->label)))
            ->concat($arrival->cashEntries->map(fn (CashEntry $entry): array => $charge($entry, $entry->entry_date, $entry->typeLabel())))
            ->sortBy('date')
            ->values();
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
