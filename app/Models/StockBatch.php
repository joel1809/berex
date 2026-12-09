<?php

namespace App\Models;

use Database\Factories\StockBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'arrival_id', 'supplier_id', 'lot_number', 'expires_at', 'quantity_received', 'quantity', 'unit_cost', 'received_at'])]
class StockBatch extends Model
{
    /** @use HasFactory<StockBatchFactory> */
    use HasFactory;

    /**
     * Number of days before expiry from which a lot is flagged.
     */
    public const EXPIRY_WARNING_DAYS = 90;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'date',
            'received_at' => 'date',
            'quantity' => 'integer',
            'quantity_received' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Arrival, $this>
     */
    public function arrival(): BelongsTo
    {
        return $this->belongsTo(Arrival::class);
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast() && ! $this->expires_at->isToday();
    }

    public function expiresSoon(): bool
    {
        return $this->expires_at !== null
            && ! $this->isExpired()
            && $this->expires_at->lte(today()->addDays(self::EXPIRY_WARNING_DAYS));
    }

    public function expiryBadgeClass(): string
    {
        return match (true) {
            $this->expires_at === null => 'status-muted',
            $this->isExpired() => 'status-danger',
            $this->expiresSoon() => 'status-warning',
            default => 'status-success',
        };
    }

    public function expiryLabel(): string
    {
        return match (true) {
            $this->expires_at === null => 'Sans péremption',
            $this->isExpired() => 'Périmé',
            $this->expiresSoon() => 'Expire bientôt',
            default => 'Valide',
        };
    }

    /**
     * Lots that still hold stock.
     *
     * @param  Builder<StockBatch>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('quantity', '>', 0);
    }

    /**
     * Lots that can still be sold: in stock and not expired.
     *
     * @param  Builder<StockBatch>  $query
     */
    public function scopeSellable(Builder $query): void
    {
        $query->available()->where(function (Builder $inner): void {
            $inner->whereNull('expires_at')->orWhereDate('expires_at', '>=', today());
        });
    }

    /**
     * First expired, first out: lots without expiry date go last; equal dates leave in order of arrival,
     * so an older supplier order is sold out before the next one.
     *
     * @param  Builder<StockBatch>  $query
     */
    public function scopeFefo(Builder $query): void
    {
        $query->orderByRaw('expires_at IS NULL')->orderBy('expires_at')->orderBy('received_at')->orderBy('id');
    }

    /**
     * @param  Builder<StockBatch>  $query
     */
    public function scopeExpiringWithin(Builder $query, int $days): void
    {
        $query->available()->whereNotNull('expires_at')->whereDate('expires_at', '<=', today()->addDays($days));
    }
}
