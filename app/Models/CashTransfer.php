<?php

namespace App\Models;

use App\Enums\TreasuryAccount;
use Database\Factories\CashTransferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money moved from one treasury account to another: it changes balances, never the profit.
 */
#[Fillable(['from_account', 'to_account', 'amount', 'transferred_at', 'label', 'recorded_by'])]
class CashTransfer extends Model
{
    /** @use HasFactory<CashTransferFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_account' => TreasuryAccount::class,
            'to_account' => TreasuryAccount::class,
            'amount' => 'decimal:2',
            'transferred_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
