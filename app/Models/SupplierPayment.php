<?php

namespace App\Models;

use App\Enums\TreasuryAccount;
use Database\Factories\SupplierPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money paid to a supplier. The automatic payment of an arrival follows its purchase cost; the others were entered by hand
 * before arrivals were paid automatically.
 */
#[Fillable(['supplier_id', 'arrival_id', 'is_automatic', 'account', 'amount', 'paid_at', 'reference', 'recorded_by'])]
class SupplierPayment extends Model
{
    /** @use HasFactory<SupplierPaymentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_automatic' => 'boolean',
            'account' => TreasuryAccount::class,
            'amount' => 'decimal:2',
            'paid_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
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
}
