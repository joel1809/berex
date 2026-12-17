<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['reference', 'customer_id', 'contact_id', 'created_by', 'status', 'ordered_at', 'total_amount', 'delivery_address', 'notes', 'validated_by', 'validated_at', 'delivered_at', 'cancelled_at'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Correlated sub-query giving the amount collected on the current order row.
     */
    public const PAID_AMOUNT_SQL = 'select coalesce(sum(payments.amount), 0) from payments where payments.order_id = orders.id';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'ordered_at' => 'date',
            'total_amount' => 'decimal:2',
            'validated_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * The person who asked for the order on behalf of the customer.
     *
     * @return BelongsTo<CustomerContact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(CustomerContact::class, 'contact_id');
    }

    /**
     * The staff member who entered the order.
     *
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function amountPaid(): float
    {
        return (float) ($this->payments_sum_amount ?? $this->payments->sum('amount'));
    }

    public function balanceDue(): float
    {
        if ($this->status === OrderStatus::Cancelled) {
            return 0.0;
        }

        return max(0.0, (float) $this->total_amount - $this->amountPaid());
    }

    /**
     * Lines can be corrected as long as the order is not cancelled, even once it has been paid:
     * the correction must then keep the total at or above the amount already collected.
     */
    public function isEditable(): bool
    {
        return $this->status !== OrderStatus::Cancelled;
    }

    /**
     * A mistaken order can be removed entirely as long as no money has been collected on it.
     */
    public function isDeletable(): bool
    {
        return ! $this->hasPayments();
    }

    /**
     * A pending or validated order can be cancelled as long as no money has been collected on it.
     */
    public function isCancellable(): bool
    {
        return $this->status->canBeCancelled() && ! $this->hasPayments();
    }

    public function hasPayments(): bool
    {
        return $this->relationLoaded('payments') ? $this->payments->isNotEmpty() : $this->payments()->exists();
    }

    /**
     * Whether goods have been taken out of stock for this order.
     */
    public function hasLeftStock(): bool
    {
        return in_array($this->status, [OrderStatus::Validated, OrderStatus::Delivered], true);
    }

    public function paymentLabel(): string
    {
        return match (true) {
            $this->status === OrderStatus::Cancelled => '—',
            $this->balanceDue() <= 0 => 'Payée',
            $this->amountPaid() > 0 => 'Partielle',
            default => 'Non payée',
        };
    }

    public function paymentBadgeClass(): string
    {
        return match ($this->paymentLabel()) {
            'Payée' => 'status-success',
            'Partielle' => 'status-warning',
            'Non payée' => 'status-danger',
            default => 'status-muted',
        };
    }

    /**
     * Orders that count as sales: goods have left the stock.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeBilled(Builder $query): void
    {
        $query->whereIn('orders.status', [OrderStatus::Validated, OrderStatus::Delivered]);
    }

    /**
     * Sales the customer has not fully paid yet.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeUnpaid(Builder $query): void
    {
        $query->billed()->whereRaw('orders.total_amount > ('.self::PAID_AMOUNT_SQL.')');
    }

    /**
     * @param  Builder<Order>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $query->where(function (Builder $inner) use ($term): void {
            $inner->where('reference', 'like', "%{$term}%")
                ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'like', "%{$term}%"));
        });
    }
}
