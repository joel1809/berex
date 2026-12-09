<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private StockService $stockService) {}

    /**
     * Create a pending order for a customer, entered by a staff member.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $lines
     * @param  array{ordered_at?: ?string, delivery_address?: ?string, notes?: ?string}  $details
     */
    public function create(Customer $customer, ?CustomerContact $contact, ?User $createdBy, array $lines, array $details = []): Order
    {
        $this->ensureCustomerCanOrder($customer, $contact);
        $quantities = $this->quantitiesByProduct($lines);
        $products = $this->orderableProducts($quantities);

        return DB::transaction(function () use ($customer, $contact, $createdBy, $details, $products, $quantities): Order {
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

            $this->replaceItems($order, $products, $quantities);

            $order->update([
                'reference' => sprintf('CMD-%s-%05d', $orderedAt->format('Y'), $order->id),
            ]);

            return $order;
        });
    }

    /**
     * Correct an order entered by mistake (wrong customer, product or quantity).
     *
     * If its goods already left the stock, they are put back into their lots and taken out again
     * with the new quantities. Prices of products already on the order stay as they were.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $lines
     * @param  array{ordered_at?: ?string, delivery_address?: ?string, notes?: ?string}  $details
     */
    public function update(Order $order, Customer $customer, ?CustomerContact $contact, array $lines, array $details, ?User $user): Order
    {
        $this->ensureCustomerCanOrder($customer, $contact, $order);
        $quantities = $this->quantitiesByProduct($lines);

        return DB::transaction(function () use ($order, $customer, $contact, $details, $quantities, $user): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->isEditable()) {
                throw new BusinessRuleException('Cette commande ne peut plus être modifiée : elle est annulée ou un paiement a déjà été enregistré.');
            }

            $frozenPrices = $order->items()->pluck('unit_price', 'product_id');
            $products = $this->orderableProducts($quantities, $frozenPrices->keys()->all());

            if ($order->hasLeftStock()) {
                $this->stockService->restoreForOrder($order, $user, 'Correction');
            }

            $order->items()->delete();
            $this->replaceItems($order, $products, $quantities, $frozenPrices->all());

            $order->update([
                'customer_id' => $customer->id,
                'contact_id' => $contact?->id,
                'ordered_at' => $details['ordered_at'] ?? $order->ordered_at,
                'delivery_address' => $details['delivery_address'] ?? $customer->address,
                'notes' => $details['notes'] ?? null,
            ]);

            if ($order->hasLeftStock()) {
                $this->stockService->consumeForOrder($order->unsetRelation('items'), $user);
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

    public function deliver(Order $order): void
    {
        $this->ensureStatus($order, OrderStatus::Validated, 'Seule une commande validée peut être marquée comme livrée.');

        $order->update([
            'status' => OrderStatus::Delivered,
            'delivered_at' => now(),
        ]);
    }

    /**
     * Cancel an order; goods already taken from stock go back to their lots.
     */
    public function cancel(Order $order, ?User $user): void
    {
        DB::transaction(function () use ($order, $user): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->status->canBeCancelled()) {
                throw new BusinessRuleException('Cette commande ne peut plus être annulée.');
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
     * @param  array{amount: float|string, method: string, reference?: ?string, paid_at: string}  $data
     */
    public function recordPayment(Order $order, array $data, User $user): Payment
    {
        if ($order->status === OrderStatus::Cancelled) {
            throw new BusinessRuleException('Impossible d\'encaisser une commande annulée.');
        }

        $order->loadMissing('payments');

        if ((float) $data['amount'] > $order->balanceDue() + 0.001) {
            throw new BusinessRuleException('Le montant dépasse le reste à payer de la commande.');
        }

        return $order->payments()->create([...$data, 'recorded_by' => $user->id]);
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
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $lines
     * @return Collection<int, int>
     */
    private function quantitiesByProduct(array $lines): Collection
    {
        return collect($lines)
            ->groupBy(fn (array $line): int => (int) $line['product_id'])
            ->map(fn ($group): int => (int) $group->sum(fn (array $line): int => (int) $line['quantity']));
    }

    /**
     * Products must be on sale, except those already on the order being corrected.
     *
     * @param  Collection<int, int>  $quantities
     * @param  array<int, int>  $alreadyOrderedIds
     * @return EloquentCollection<int, Product>
     */
    private function orderableProducts(Collection $quantities, array $alreadyOrderedIds = []): EloquentCollection
    {
        $products = Product::query()
            ->whereKey($quantities->keys())
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $alreadyOrderedIds))
            ->get();

        if ($products->count() !== $quantities->count()) {
            throw new BusinessRuleException('Un des produits demandés n\'est plus disponible à la vente.');
        }

        return $products;
    }

    /**
     * @param  EloquentCollection<int, Product>  $products
     * @param  Collection<int, int>  $quantities
     * @param  array<int, string>  $frozenPrices  unit price already agreed, by product id
     */
    private function replaceItems(Order $order, EloquentCollection $products, Collection $quantities, array $frozenPrices = []): void
    {
        $total = 0;

        foreach ($products as $product) {
            $quantity = $quantities[$product->id];
            $unitPrice = $frozenPrices[$product->id] ?? $product->unit_price;
            $lineTotal = round((float) $unitPrice * $quantity, 2);
            $total += $lineTotal;

            $order->items()->create([
                'product_id' => $product->id,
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
