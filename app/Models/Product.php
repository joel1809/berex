<?php

namespace App\Models;

use App\Enums\ProductType;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_id', 'type', 'reference', 'name', 'description', 'unit', 'unit_price', 'alert_threshold', 'is_active'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Units of the products sold by the roll, which share the roll alert threshold.
     *
     * @var list<string>
     */
    public const ROLL_UNITS = ['rouleau', 'rouleaux'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'unit_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'alert_threshold' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<StockBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->alert_threshold;
    }

    public function stockBadgeClass(): string
    {
        return match (true) {
            $this->stock_quantity === 0 => 'status-danger',
            $this->isLowStock() => 'status-warning',
            default => 'status-success',
        };
    }

    public function stockLabel(): string
    {
        return match (true) {
            $this->stock_quantity === 0 => 'Rupture',
            $this->isLowStock() => 'Stock faible',
            default => 'En stock',
        };
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->whereColumn('stock_quantity', '<=', 'alert_threshold');
    }

    /**
     * Products sold by the roll.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeSoldByTheRoll(Builder $query): void
    {
        $query->whereIn('unit', self::ROLL_UNITS);
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $query->where(function (Builder $inner) use ($term): void {
            $inner->where('name', 'like', "%{$term}%")
                ->orWhere('reference', 'like', "%{$term}%");
        });
    }
}
