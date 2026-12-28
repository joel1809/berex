<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private StockService $stockService, private TreasuryService $treasury) {}

    /**
     * Create a pending order for a customer, entered by a staff member.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string, arrival_id?: int|string|null}>  $lines
     * @param  array{ordered_at?: ?string, delivery_address?: ?string, notes?: ?string}  $details
     */
    public function create(Customer $customer, ?CustomerContact $contact, ?User $createdBy, array $lines, array $details = []): Order
    {
        $this->ensureCustomerCanOrder($customer, $contact);
        $linesByProduct = $this->linesByProduct($lines);
        $products = $this->orderableProducts($linesByProduct);
        $this->ensureArrivalsHoldProducts($linesByProduct, $products);

        return DB::transaction(function () use ($customer, $contact, $createdBy, $details, $products, $linesByProduct): Order {
            $orderedAt = Carbon::parse($details['ordered_at'] ?? today());

            $order = $customer->orders()->create([
                'reference' => 'TMP-'.uniqid(),
                'contact_id' => $contact?->id,
                'created_by' => $createdBy?->id,
                'status' => OrderStatus::Pending,
                'ordered_at' => $orderedAt,
                'delivery_address' => $details['delivery_address'] ?? $customer->address,
                'notes' => $details['notes'] ?? null,
            ]);

            $this->replaceItems($order, $products, $linesByProduct);

            $order->update([
                'reference' => sprintf('CMD-%s-%05d', $orderedAt->format('Y'), $order->id),
            ]);

            return $order;
        });
    }

    /**
     * Correct an order entered by mistake (wrong customer, product or quantity).
     *
     * If its goods already left the stock and its lines change, they are put back into their lots and taken out again
     * with the new quantities, from the same lots first. Prices of products already on the order stay as they were.
     * A paid order can be corrected too, but its new total cannot fall below what was already collected,
     * since the application does not handle refunds.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string, arrival_id?: int|string|null}>  $lines
     * @param  array{ordered_at?: ?string, delivery_address?: ?string, notes?: ?string}  $details
     */
    public function update(Order $order, Customer $customer, ?CustomerContact $contact, array $lines, array $details, ?User $user): Order
    {
        $this->ensureCustomerCanOrder($customer, $contact, $order);
        $linesByProduct = $this->linesByProduct($lines);

        return DB::transaction(function () use ($order, $customer, $contact, $details, $linesByProduct, $user): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->isEditable()) {
                throw new BusinessRuleException('Une commande annulée ne peut plus être modifiée.');
            }

            $frozenPrices = $order->items()->pluck('unit_price', 'product_id');
            $products = $this->orderableProducts($linesByProduct, $frozenPrices->keys()->all());
            $this->ensureArrivalsHoldProducts($linesByProduct, $products);

            $movesStock = $order->hasLeftStock() && ! $this->keepsSameLines($order, $linesByProduct);
            $returnedQuantities = [];

            if ($movesStock) {
                $this->stockService->lockProducts([...$frozenPrices->keys(), ...$linesByProduct->keys()]);
                $returnedQuantities = $this->stockService->restoreForOrder($order, $user, 'Correction');
            }

            $order->items()->delete();
            $this->replaceItems($order, $products, $linesByProduct, $frozenPrices->all());

            $amountPaid = (float) $order->payments()->sum('amount');

            if ((float) $order->total_amount + 0.001 < $amountPaid) {
                throw new BusinessRuleException(sprintf(
                    'Le nouveau total (%s) serait inférieur au montant déjà encaissé (%s) : la correction est refusée.',
                    Money::format((float) $order->total_amount),
                    Money::format($amountPaid),
                ));
            }

            $order->update([
                'customer_id' => $customer->id,
                'contact_id' => $contact?->id,
                'ordered_at' => $details['ordered_at'] ?? $order->ordered_at,
                'delivery_address' => $details['delivery_address'] ?? $customer->address,
                'notes' => $details['notes'] ?? null,
            ]);

            if ($movesStock) {
                $this->stockService->consumeForOrder($order->unsetRelation('items'), $user, $returnedQuantities);
            }

            return $order;
        });
    }

    /**
     * Remove an order entered by mistake. Goods already taken out of stock go back to their lots;
     * the stock history keeps a trace of the removal.
     */
    public function delete(Order $order, ?User $user): void
    {
        DB::transaction(function () use ($order, $user): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->isDeletable()) {
                throw new BusinessRuleException('Impossible de supprimer une commande sur laquelle un paiement a été enregistré.');
            }

            if ($order->hasLeftStock()) {
                $this->stockService->restoreForOrder($order, $user, 'Suppression');
            }

            $order->delete();
        });
    }

    /**
     * Confirm a pending order and take the goods out of stock.
     */
    public function validate(Order $order, User $user): void
    {
        DB::transaction(function () use ($order, $user): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $this->ensureStatus($order, OrderStatus::Pending, 'Seule une commande en attente peut être validée.');

            $this->stockService->consumeForOrder($order, $user);

            $order->update([
                'status' => OrderStatus::Validated,
                'validated_by' => $user->id,
                'validated_at' => now(),
            ]);
        });
    }

    /**
     * Mark a validated order as delivered. The order is locked so that a cancellation made at the same
     * moment (which puts the goods back in stock) cannot be overwritten.
     */
    public function deliver(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $this->ensureStatus($order, OrderStatus::Validated, 'Seule une commande validée peut être marquée comme livrée.');

            $order->update([
                'status' => OrderStatus::Delivered,
                'delivered_at' => now(),
            ]);
        });
    }

    /**
     * Cancel an order; goods already taken from stock go back to their lots.
     * An order on which money was collected cannot be cancelled: the application does not handle refunds,
     * so the payment would stay in the treasury while the sale left the revenue.
     */
    public function cancel(Order $order, ?User $user): void
    {
        DB::transaction(function () use ($order, $user): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->status->canBeCancelled()) {
                throw new BusinessRuleException('Cette commande ne peut plus être annulée.');
            }

            if ($order->hasPayments()) {
                throw new BusinessRuleException('Impossible d\'annuler une commande sur laquelle un paiement a été enregistré.');
            }

            if ($order->status === OrderStatus::Validated) {
                $this->stockService->restoreForOrder($order, $user);
            }

            $order->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
            ]);
        });
    }

    /**
     * Collect money on an order. The order is locked while the balance is checked, so two payments
     * entered at the same moment cannot together exceed what is due.
     *
     * @param  array{amount: float|string, method: string, reference?: ?string, paid_at: string}  $data
     */
    public function recordPayment(Order $order, array $data, User $user): Payment
    {
        return DB::transaction(function () use ($order, $data, $user): Payment {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status === OrderStatus::Cancelled) {
                throw new BusinessRuleException('Impossible d\'encaisser une commande annulée.');
            }

            $order->load('payments');

            if ((float) $data['amount'] > $order->balanceDue() + 0.001) {
                throw new BusinessRuleException('Le montant dépasse le reste à payer de la commande.');
            }

            return $order->payments()->create([...$data, 'recorded_by' => $user->id]);
        });
    }

    /**
     * Remove a payment entered by mistake (wrong amount, method or order). The money leaves the account
     * it had been put in, which must not become overdrawn because of it.
     */
    public function deletePayment(Order $order, Payment $payment): void
    {
        $this->treasury->withoutOverdraft([[$payment->method->account(), $payment->paid_at]], function () use ($order, $payment): void {
            Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment->delete();
        });
    }

    private function ensureCustomerCanOrder(Customer $customer, ?CustomerContact $contact, ?Order $existingOrder = null): void
    {
        if ($contact !== null && $contact->customer_id !== $customer->id) {
            throw new BusinessRuleException('Ce demandeur n\'appartient pas à ce client.');
        }

        $keepsSameCustomer = $existingOrder !== null && $existingOrder->customer_id === $customer->id;

        if (! $customer->is_active && ! $keepsSameCustomer) {
            throw new BusinessRuleException('Ce compte client est désactivé : impossible de commander.');
        }
    }

    /**
     * Merge the lines of a same product. A product is served from a single arrival per order,
     * so that each sale out of a lot matches exactly one order line.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string, arrival_id?: int|string|null}>  $lines
     * @return Collection<int, array{quantity: int, arrival_id: ?int}> keyed by product id
     */
    private function linesByProduct(array $lines): Collection
    {
        return collect($lines)
            ->groupBy(fn (array $line): int => (int) $line['product_id'])
            ->map(function (Collection $group): array {
                $arrivalIds = $group
                    ->map(fn (array $line): ?int => filled($line['arrival_id'] ?? null) ? (int) $line['arrival_id'] : null)
                    ->unique();

                if ($arrivalIds->count() > 1) {
                    throw new BusinessRuleException('Un même produit ne peut venir que d\'un seul arrivage par commande : regroupez ses lignes ou choisissez « Automatique ».');
                }

                return [
                    'quantity' => (int) $group->sum(fn (array $line): int => (int) $line['quantity']),
                    'arrival_id' => $arrivalIds->first(),
                ];
            });
    }

    /**
     * Whether a correction leaves the products, quantities and arrivals of the order as they are.
     *
     * @param  Collection<int, array{quantity: int, arrival_id: ?int}>  $linesByProduct
     */
    private function keepsSameLines(Order $order, Collection $linesByProduct): bool
    {
        $currentLines = $order->items()->get()->mapWithKeys(fn (OrderItem $item): array => [
            $item->product_id => ['quantity' => $item->quantity, 'arrival_id' => $item->arrival_id],
        ]);

        return $currentLines->sortKeys()->all() === $linesByProduct->sortKeys()->all();
    }

    /**
     * A line tied to an arrival must name a product that this arrival actually brought in.
     *
     * @param  Collection<int, array{quantity: int, arrival_id: ?int}>  $linesByProduct
     * @param  EloquentCollection<int, Product>  $products
     */
    private function ensureArrivalsHoldProducts(Collection $linesByProduct, EloquentCollection $products): void
    {
        $requested = $linesByProduct->filter(fn (array $line): bool => $line['arrival_id'] !== null);

        if ($requested->isEmpty()) {
            return;
        }

        $received = StockBatch::query()
            ->with('arrival')
            ->whereIn('arrival_id', $requested->pluck('arrival_id')->unique())
            ->whereIn('product_id', $requested->keys())
            ->get()
            ->keyBy(fn (StockBatch $batch): string => $batch->arrival_id.'-'.$batch->product_id);

        foreach ($requested as $productId => $line) {
            if (! $received->has($line['arrival_id'].'-'.$productId)) {
                throw new BusinessRuleException(sprintf(
                    'L\'arrivage choisi pour « %s » ne contient pas ce produit.',
                    $products->find($productId)?->name,
                ));
            }
        }
    }

    /**
     * Products must be on sale, except those already on the order being corrected.
     *
     * @param  Collection<int, array{quantity: int, arrival_id: ?int}>  $linesByProduct
     * @param  array<int, int>  $alreadyOrderedIds
     * @return EloquentCollection<int, Product>
     */
    private function orderableProducts(Collection $linesByProduct, array $alreadyOrderedIds = []): EloquentCollection
    {
        $products = Product::query()
            ->whereKey($linesByProduct->keys())
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $alreadyOrderedIds))
            ->get();

        if ($products->count() !== $linesByProduct->count()) {
            throw new BusinessRuleException('Un des produits demandés n\'est plus disponible à la vente.');
        }

        return $products;
    }

    /**
     * @param  EloquentCollection<int, Product>  $products
     * @param  Collection<int, array{quantity: int, arrival_id: ?int}>  $linesByProduct
     * @param  array<int, string>  $frozenPrices  unit price already agreed, by product id
     */
    private function replaceItems(Order $order, EloquentCollection $products, Collection $linesByProduct, array $frozenPrices = []): void
    {
        $total = 0;

        foreach ($products as $product) {
            $quantity = $linesByProduct[$product->id]['quantity'];
            $unitPrice = $frozenPrices[$product->id] ?? $product->unit_price;
            $lineTotal = round((float) $unitPrice * $quantity, 2);
            $total += $lineTotal;

            if ($total > Money::MAX) {
                throw new BusinessRuleException('Le total de la commande dépasse le maximum de '.Money::format(Money::MAX).' : vérifiez les quantités et les prix.');
            }

            $order->items()->create([
                'product_id' => $product->id,
                'arrival_id' => $linesByProduct[$product->id]['arrival_id'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ]);
        }

        $order->update(['total_amount' => $total]);
    }

    private function ensureStatus(Order $order, OrderStatus $expected, string $message): void
    {
        if ($order->status !== $expected) {
            throw new BusinessRuleException($message);
        }
    }
}
