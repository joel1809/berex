<?php

namespace App\Models;

use App\Enums\CashEntryCategory;
use Database\Factories\ExpenseTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A type of charge chosen when recording an expense; its category gives the accounting nature of those expenses.
 */
#[Fillable(['name', 'category', 'is_active'])]
class ExpenseType extends Model
{
    /** @use HasFactory<ExpenseTypeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => CashEntryCategory::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<CashEntry, $this>
     */
    public function cashEntries(): HasMany
    {
        return $this->hasMany(CashEntry::class);
    }

    /**
     * @return HasMany<ArrivalExpense, $this>
     */
    public function arrivalExpenses(): HasMany
    {
        return $this->hasMany(ArrivalExpense::class);
    }

    /**
     * Types that can be charged to an arrival: active, and counting in the profit as arrival expenses always do.
     *
     * @param  Builder<ExpenseType>  $query
     */
    public function scopeChargeableToArrivals(Builder $query): void
    {
        $query->active()->whereIn('category', array_filter(
            CashEntryCategory::expenses(),
            fn (CashEntryCategory $category): bool => $category->affectsProfit(),
        ));
    }

    /**
     * @param  Builder<ExpenseType>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
