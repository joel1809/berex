<?php

namespace App\Services;

use App\Enums\TreasuryAccount;
use App\Exceptions\BusinessRuleException;
use App\Models\Arrival;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * What the company owes its suppliers: the purchase cost of the lots received from them, minus what was paid.
 */
class SupplierAccountService
{
    public function __construct(private TreasuryService $treasury) {}

    /**
     * Suppliers with purchases or payments, largest debt first.
     *
     * @return Collection<int, array{supplier: Supplier, purchases: float, paid: float, due: float}>
     */
    public function balances(): Collection
    {
        $purchases = StockBatch::query()
            ->whereNotNull('supplier_id')
            ->selectRaw('supplier_id, sum(quantity_received * coalesce(unit_cost, 0)) as total')
            ->groupBy('supplier_id')
            ->pluck('total', 'supplier_id');

        $payments = SupplierPayment::query()
            ->selectRaw('supplier_id, sum(amount) as total')
            ->groupBy('supplier_id')
            ->pluck('total', 'supplier_id');

        $supplierIds = $purchases->keys()->merge($payments->keys())->unique();

        return Supplier::query()->findMany($supplierIds)
            ->map(fn (Supplier $supplier): array => [
                'supplier' => $supplier,
                'purchases' => (float) ($purchases[$supplier->id] ?? 0),
                'paid' => (float) ($payments[$supplier->id] ?? 0),
                'due' => (float) ($purchases[$supplier->id] ?? 0) - (float) ($payments[$supplier->id] ?? 0),
            ])
            ->sortByDesc('due')
            ->values();
    }

    /**
     * Record a payment to a supplier; when it settles an arrival, the arrival must come from that supplier.
     *
     * @param  array{supplier_id?: ?int, arrival_id?: ?int, account: string, amount: float|string, paid_at: string, reference?: ?string}  $data
     */
    public function recordPayment(array $data, User $user): SupplierPayment
    {
        $arrival = isset($data['arrival_id']) ? Arrival::query()->findOrFail($data['arrival_id']) : null;
        $supplierId = $data['supplier_id'] ?? $arrival?->supplier_id;

        if ($supplierId === null) {
            throw new BusinessRuleException('Indiquez d\'abord le fournisseur de cet arrivage pour pouvoir le payer.');
        }

        if ($arrival !== null && $arrival->supplier_id !== (int) $supplierId) {
            throw new BusinessRuleException('Cet arrivage ne provient pas de ce fournisseur.');
        }

        return $this->treasury->withoutOverdraft([[TreasuryAccount::from($data['account']), $data['paid_at']]], fn (): SupplierPayment => SupplierPayment::create([
            'supplier_id' => $supplierId,
            'arrival_id' => $arrival?->id,
            'account' => $data['account'],
            'amount' => $data['amount'],
            'paid_at' => $data['paid_at'],
            'reference' => $data['reference'] ?? null,
            'recorded_by' => $user->id,
        ]));
    }
}
