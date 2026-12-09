<?php

namespace App\Models;

use App\Enums\TreasuryAccount;
use Database\Factories\ArrivalExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['arrival_id', 'label', 'amount', 'account', 'spent_at'])]
class ArrivalExpense extends Model
{
    /** @use HasFactory<ArrivalExpenseFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'account' => TreasuryAccount::class,
            'spent_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Arrival, $this>
     */
    public function arrival(): BelongsTo
    {
        return $this->belongsTo(Arrival::class);
    }
}
