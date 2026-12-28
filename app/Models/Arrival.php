<?php

namespace App\Models;

use App\Enums\TreasuryAccount;
use Database\Factories\ArrivalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A supplier order received in stock, numbered per year ("Commande 1 – 2027").
 * It is paid to its supplier from its account as soon as it is recorded, and archived automatically once all of its lots are empty.
 */
#[Fillable(['year', 'number', 'supplier_id', 'account', 'ordered_at', 'received_at', 'notes', 'created_by', 'closed_at'])]
class Arrival extends Model
{
    /** @use HasFactory<ArrivalFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'number' => 'integer',
            'account' => TreasuryAccount::class,
            'ordered_at' => 'date',
            'received_at' => 'date',
            'closed_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<StockBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    /**
     * @return HasMany<ArrivalExpense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(ArrivalExpense::class);
    }

    /**
     * Expenses of the treasury tied to this arrival; they add to its cost like its own expenses.
     *
     * @return HasMany<CashEntry, $this>
     */
    public function cashEntries(): HasMany
    {
        return $this->hasMany(CashEntry::class);
    }

    /**
     * @return HasMany<SupplierPayment, $this>
     */
    public function supplierPayments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function label(): Attribute
    {
        return Attribute::get(fn (): string => "Commande {$this->number} – {$this->year}");
    }

    public function isArchived(): bool
    {
        return $this->closed_at !== null;
    }

    /**
     * Archive the arrival once every lot it brought in is empty, and reopen it if stock comes back
     * (cancelled sale, inventory correction).
     *
     * To be called once the stock operation is committed: two sales emptying the last two lots at the same moment do not
     * see each other's quantities before that, and neither would archive the arrival. The lock makes them check in turn.
     */
    public function syncArchiveState(): void
    {
        DB::transaction(function (): void {
            $arrival = self::query()->lockForUpdate()->findOrFail($this->id);
            $isSoldOut = $arrival->batches()->exists() && (int) $arrival->batches()->sum('quantity') === 0;

            if ($isSoldOut !== $arrival->isArchived()) {
                $arrival->update(['closed_at' => $isSoldOut ? now() : null]);
            }
        });
    }

    /**
     * @param  Builder<Arrival>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('closed_at');
    }

    /**
     * @param  Builder<Arrival>  $query
     */
    public function scopeArchived(Builder $query): void
    {
        $query->whereNotNull('closed_at');
    }
}
