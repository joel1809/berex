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

    /**
     * The sale unit agreed with a quantity: "flacon" for 1, "flacons" for 8.
     *
     * Only the first word is put in the plural ("boîte de 10" becomes "boîtes de 10"), and
     * abbreviations such as "L", "kg" or "ml" never change.
     */
    public function unitFor(int|float $quantity): string
    {
        $unit = (string) $this->unit;

        if (abs($quantity) < 2) {
            return $unit;
        }

        [$firstWord, $rest] = array_pad(explode(' ', $unit, 2), 2, null);

        if (! preg_match('/^\p{Ll}{3,}$/u', $firstWord) || preg_match('/[sxz]$/u', $firstWord)) {
            return $unit;
        }

        $plural = preg_match('/(eau|au|eu)$/u', $firstWord) ? $firstWord.'x' : $firstWord.'s';

        return $rest === null ? $plural : $plural.' '.$rest;
    }

    /**
     * A quantity followed by its agreed unit, such as "8 flacons".
     */
    public function quantityLabel(int|float $quantity): string
    {
        return number_format($quantity, 0, ',', ' ').' '.$this->unitFor($quantity);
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
