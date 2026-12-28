<?php

namespace App\Models;

use App\Enums\CashEntryCategory;
use App\Enums\TreasuryAccount;
use Database\Factories\CashEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A manual treasury operation (expense or receipt) that is neither a sale nor a supplier purchase.
 * An expense tied to an arrival counts in the cost of that arrival instead of the operating expenses.
 */
#[Fillable(['category', 'expense_type_id', 'beneficiary_id', 'arrival_id', 'account', 'label', 'amount', 'entry_date', 'reference', 'recorded_by'])]
class CashEntry extends Model
{
    /** @use HasFactory<CashEntryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => CashEntryCategory::class,
            'account' => TreasuryAccount::class,
            'amount' => 'decimal:2',
            'entry_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<ExpenseType, $this>
     */
    public function expenseType(): BelongsTo
    {
        return $this->belongsTo(ExpenseType::class);
    }

    /**
     * @return BelongsTo<Beneficiary, $this>
     */
    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(Beneficiary::class);
    }

    /**
     * @return BelongsTo<Arrival, $this>
     */
    public function arrival(): BelongsTo
    {
        return $this->belongsTo(Arrival::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function isIncome(): bool
    {
        return $this->category->isIncome();
    }

    /**
     * The type of charge, or the category for receipts and for expenses recorded before types existed.
     */
    public function typeLabel(): string
    {
        return $this->expenseType?->name ?? $this->category->label();
    }
}
