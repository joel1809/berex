<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Arrival;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function __construct(private StockAlertService $stockAlerts) {}

    /**
     * Record the reception of a new lot. A lot of an arrival always takes the arrival's supplier,
     * so that the supplier's account matches the arrival it is paid for.
     *
     * @param  array{lot_number: string, quantity: int, expires_at?: ?string, arrival_id?: ?int, supplier_id?: ?int, unit_cost?: ?float, received_at?: ?string, reason?: ?string}  $data
     */
    public function receive(Product $product, array $data, ?User $user): StockBatch
    {
        return DB::transaction(function () use ($product, $data, $user): StockBatch {
            $this->lockProducts([$product->id]);
            $arrival = isset($data['arrival_id']) ? Arrival::findOrFail($data['arrival_id']) : null;

            $batch = $product->batches()->create([
                'arrival_id' => $arrival?->id,
                'supplier_id' => $arrival?->supplier_id ?? $data['supplier_id'] ?? null,
                'lot_number' => $data['lot_number'],
                'expires_at' => $data['expires_at'] ?? null,
                'quantity_received' => $data['quantity'],
                'quantity' => $data['quantity'],
                'unit_cost' => $data['unit_cost'] ?? null,
                'received_at' => $data['received_at'] ?? today(),
            ]);

            $this->record($product, $batch, StockMovementType::Entry, $data['quantity'], $user, $data['reason'] ?? 'Réception fournisseur');

            return $batch;
        });
    }

    /**
     * Set a lot to the quantity counted during an inventory.
     */
    public function adjust(StockBatch $batch, int $countedQuantity, string $reason, ?User $user): void
    {
        DB::transaction(function () use ($batch, $countedQuantity, $reason, $user): void {
            $this->lockProducts([$batch->product_id]);
            $batch = StockBatch::query()->lockForUpdate()->findOrFail($batch->id);
            $difference = $countedQuantity - $batch->quantity;

            if ($difference === 0) {
                throw new BusinessRuleException('La quantité saisie est identique au stock du lot.');
            }

            $batch->update(['quantity' => $countedQuantity]);
            $this->record($batch->product, $batch, StockMovementType::Adjustment, $difference, $user, $reason);
        });
    }

    /**
     * Remove what is left of an expired or damaged lot.
     */
    public function writeOff(StockBatch $batch, string $reason, ?User $user): void
    {
        DB::transaction(function () use ($batch, $reason, $user): void {
            $this->lockProducts([$batch->product_id]);
            $batch = StockBatch::query()->lockForUpdate()->findOrFail($batch->id);

            if ($batch->quantity === 0) {
                throw new BusinessRuleException('Ce lot est déjà vide.');
            }

            $quantity = $batch->quantity;
            $batch->update(['quantity' => 0]);
            $this->record($batch->product, $batch, StockMovementType::Expired, -$quantity, $user, $reason);
        });
    }

    /**
     * Take the ordered quantities out of stock, earliest expiry first.
     * A line tied to an arrival only takes from that arrival's lots.
     * When an order is corrected, the goods it already took stay taken from the same lots, even expired since:
     * the customer has them. Only what is added to the order comes from the lots that can be sold now.
     * Must run inside the caller's transaction.
     *
     * @param  array<int, int>  $returnedQuantities  quantity the order had taken from each lot, by lot id
     */
    public function consumeForOrder(Order $order, ?User $user, array $returnedQuantities = []): void
    {
        $order->loadMissing(['items.product', 'items.arrival']);
        $this->lockProducts($order->items->pluck('product_id')->all());

        foreach ($order->items as $item) {
            $remaining = $item->quantity;
            $taken = [];

            $batches = StockBatch::query()
                ->where('product_id', $item->product_id)
                ->when($item->arrival_id, fn ($query, $arrivalId) => $query->where('arrival_id', $arrivalId))
                ->where(fn ($query) => $query->sellable()->orWhereIn('id', array_keys($returnedQuantities)))
                ->fefo()
                ->lockForUpdate()
                ->get();

            foreach ($batches as $batch) {
                $taken[$batch->id] = min($returnedQuantities[$batch->id] ?? 0, $batch->quantity, $remaining);
                $remaining -= $taken[$batch->id];
            }

            foreach ($batches->reject(fn (StockBatch $batch): bool => $batch->isExpired()) as $batch) {
                $added = min($batch->quantity - $taken[$batch->id], $remaining);
                $taken[$batch->id] += $added;
                $remaining -= $added;
            }

            if ($remaining > 0) {
                throw new BusinessRuleException(sprintf(
                    'Stock insuffisant pour « %s »%s : %d demandé(s), %d disponible(s) non périmé(s).',
                    $item->product->name,
                    $item->arrival ? ' dans '.$item->arrival->label : '',
                    $item->quantity,
                    $item->quantity - $remaining,
                ));
            }

            foreach ($batches->filter(fn (StockBatch $batch): bool => $taken[$batch->id] > 0) as $batch) {
                $batch->decrement('quantity', $taken[$batch->id]);

                $this->record($item->product, $batch, StockMovementType::OrderExit, -$taken[$batch->id], $user, 'Commande '.$order->reference, $order);
            }
        }
    }

    /**
     * Put back into their original lots the quantities still out for an order
     * (exits minus what earlier corrections already returned).
     * Must run inside the caller's transaction.
     *
     * @return array<int, int> quantity put back, by lot id
     */
    public function restoreForOrder(Order $order, ?User $user, string $reason = 'Annulation'): array
    {
        $returnedQuantities = [];
        $outstanding = $order->stockMovements()
            ->whereIn('type', [StockMovementType::OrderExit, StockMovementType::OrderReturn])
            ->selectRaw('product_id, stock_batch_id, -sum(quantity) as quantity_out')
            ->groupBy('product_id', 'stock_batch_id')
            ->get();

        $this->lockProducts($outstanding->pluck('product_id')->all());

        foreach ($outstanding as $line) {
            $quantity = (int) $line->quantity_out;

            if ($quantity <= 0) {
                continue;
            }

            $product = Product::findOrFail($line->product_id);
            $batch = $line->stock_batch_id ? StockBatch::query()->lockForUpdate()->find($line->stock_batch_id) : null;

            if ($batch !== null) {
                $batch->increment('quantity', $quantity);
                $returnedQuantities[$batch->id] = $quantity;
            }

            $this->record($product, $batch, StockMovementType::OrderReturn, $quantity, $user, $reason.' '.$order->reference, $order);
        }

        return $returnedQuantities;
    }

    /**
     * Make the stock operations on these products wait for each other until the current transaction ends, so that
     * two of them at the same moment cannot leave a wrong stock total. Always locked in the same order (no deadlock).
     *
     * @param  array<int, int|string>  $productIds
     */
    public function lockProducts(array $productIds): void
    {
        Product::query()->whereKey($productIds)->orderBy('id')->lockForUpdate()->pluck('id');
    }

    /**
     * Quantity that can be sold now (lots in stock and not expired).
     */
    public function sellableQuantity(Product $product): int
    {
        return (int) $product->batches()->sellable()->sum('quantity');
    }

    private function record(Product $product, ?StockBatch $batch, StockMovementType $type, int $quantity, ?User $user, ?string $reason, ?Order $order = null): void
    {
        StockMovement::create([
            'product_id' => $product->id,
            'stock_batch_id' => $batch?->id,
            'order_id' => $order?->id,
            'user_id' => $user?->id,
            'type' => $type,
            'quantity' => $quantity,
            'reason' => $reason,
        ]);

        $previousQuantity = (int) Product::query()->whereKey($product->id)->lockForUpdate()->value('stock_quantity');
        $stockQuantity = (int) $product->batches()->lockForUpdate()->sum('quantity');

        Product::query()->whereKey($product->id)->update(['stock_quantity' => $stockQuantity]);
        $product->forceFill(['stock_quantity' => $stockQuantity])->syncOriginalAttribute('stock_quantity');

        if ($batch?->arrival_id !== null) {
            $arrivalId = $batch->arrival_id;
            DB::afterCommit(fn () => Arrival::query()->find($arrivalId)?->syncArchiveState());
        }

        $this->stockAlerts->checkThresholdCrossed($product, $previousQuantity);
    }
}
