<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Arrival;
use App\Models\StockBatch;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Payments to suppliers. There is no credit with them: an arrival is paid as soon as it is recorded.
 */
class SupplierAccountService
{
    public function __construct(private TreasuryService $treasury) {}

    /**
     * Keep the automatic payment of an arrival equal to its purchase cost (minus what was paid by hand before payments
     * were automatic), taken from the arrival's account on the day it arrived. Refused if the account lacks the money.
     */
    public function settle(Arrival $arrival, ?User $user): void
    {
        DB::transaction(function () use ($arrival, $user): void {
            $this->treasury->lock();
            $arrival = Arrival::query()->lockForUpdate()->findOrFail($arrival->id);
            $payment = $arrival->supplierPayments()->where('is_automatic', true)->first();
            $purchaseCost = (float) $arrival->batches()->selectRaw('coalesce(sum(quantity_received * coalesce(unit_cost, 0)), 0) as total')->value('total');
            $paidByHand = (float) $arrival->supplierPayments()->where('is_automatic', false)->sum('amount');
            $amount = round($purchaseCost - $paidByHand, (int) config('berex.currency_decimals'));

            if ($amount <= 0) {
                $payment?->delete();

                return;
            }

            if ($amount > Money::MAX) {
                throw new BusinessRuleException('Le coût d\'achat de l\'arrivage dépasse le maximum de '.Money::format(Money::MAX).' : vérifiez les quantités et les coûts unitaires.');
            }

            $payment ??= new SupplierPayment(['arrival_id' => $arrival->id, 'is_automatic' => true, 'recorded_by' => $user?->id]);
            $payment->fill([
                'supplier_id' => $arrival->supplier_id,
                'account' => $arrival->account,
                'amount' => $amount,
                'paid_at' => $arrival->received_at,
            ]);

            $this->treasury->withoutOverdraft([[$arrival->account, $arrival->received_at]], fn (): bool => $payment->save());
        });
    }

    /**
     * Remove a payment entered by hand. If it was for an arrival, the automatic payment takes over its amount.
     */
    public function deletePayment(SupplierPayment $payment, User $user): void
    {
        if ($payment->is_automatic) {
            throw new BusinessRuleException('Ce paiement suit le coût d\'achat de l\'arrivage : corrigez plutôt le coût des produits reçus.');
        }

        DB::transaction(function () use ($payment, $user): void {
            $this->treasury->lock();
            $payment->delete();

            if ($payment->arrival !== null) {
                $this->settle($payment->arrival, $user);
            }
        });
    }

    /**
     * What each supplier was paid, largest total first; payments of arrivals without a supplier come under a null one.
     *
     * @return Collection<int, SupplierPayment> with the supplier loaded, payments_count and total_paid
     */
    public function totalsBySupplier(): Collection
    {
        return SupplierPayment::query()
            ->with('supplier')
            ->selectRaw('supplier_id, count(*) as payments_count, sum(amount) as total_paid')
            ->groupBy('supplier_id')
            ->orderByDesc('total_paid')
            ->get();
    }

    /**
     * Arrivals recorded before payments were automatic and not fully paid; saving them again settles them.
     *
     * @return Collection<int, Arrival> with purchase_cost and supplier_payments_sum_amount
     */
    public function unsettledArrivals(): Collection
    {
        return Arrival::query()
            ->select('arrivals.*')
            ->selectSub(StockBatch::query()->selectRaw('sum(quantity_received * coalesce(unit_cost, 0))')->whereColumn('arrival_id', 'arrivals.id'), 'purchase_cost')
            ->withSum('supplierPayments', 'amount')
            ->orderBy('received_at')
            ->get()
            ->filter(fn (Arrival $arrival): bool => (float) $arrival->purchase_cost - (float) $arrival->supplier_payments_sum_amount >= (float) Money::step())
            ->values();
    }
}
