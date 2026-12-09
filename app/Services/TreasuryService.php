<?php

namespace App\Services;

use App\Enums\CashEntryCategory;
use App\Enums\PaymentMethod;
use App\Enums\TreasuryAccount;
use App\Models\ArrivalExpense;
use App\Models\CashEntry;
use App\Models\CashTransfer;
use App\Models\Payment;
use App\Models\SupplierPayment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Money in and out of the company's accounts (cash, bank, mobile money).
 *
 * Inflows: customer payments (account deduced from the payment method), receipts and incoming transfers.
 * Outflows: expenses, supplier payments, arrival expenses and outgoing transfers.
 */
class TreasuryService
{
    /**
     * Balance of every account at the end of the given day (today when omitted).
     *
     * @return array<string, float> keyed by account value
     */
    public function balances(?CarbonInterface $until = null): array
    {
        $balances = array_fill_keys(array_map(fn (TreasuryAccount $account): string => $account->value, TreasuryAccount::cases()), 0.0);
        $until = ($until ?? today())->toDateString();

        Payment::query()->where('paid_at', '<=', $until)
            ->selectRaw('method, sum(amount) as total')->groupBy('method')->toBase()->get()
            ->each(function ($row) use (&$balances): void {
                $balances[PaymentMethod::from($row->method)->account()->value] += (float) $row->total;
            });

        CashEntry::query()->where('entry_date', '<=', $until)
            ->selectRaw('account, category, sum(amount) as total')->groupBy('account', 'category')->toBase()->get()
            ->each(function ($row) use (&$balances): void {
                $sign = CashEntryCategory::from($row->category)->isIncome() ? 1 : -1;
                $balances[$row->account] += $sign * (float) $row->total;
            });

        $this->addTotals($balances, CashTransfer::query()->where('transferred_at', '<=', $until), 'to_account', 1);
        $this->addTotals($balances, CashTransfer::query()->where('transferred_at', '<=', $until), 'from_account', -1);
        $this->addTotals($balances, SupplierPayment::query()->where('paid_at', '<=', $until), 'account', -1);
        $this->addTotals($balances, ArrivalExpense::query()->where('spent_at', '<=', $until), 'account', -1);

        return $balances;
    }

    /**
     * Every movement of the period, oldest first, with the running balance of the account (or of all accounts).
     *
     * @return array{opening: float, closing: float, inflow: float, outflow: float, lines: Collection<int, array{date: CarbonInterface, account: TreasuryAccount, label: string, detail: string, amount: float, balance: float, url: ?string, transfer: ?CashTransfer}>}
     */
    public function journal(CarbonInterface $from, CarbonInterface $to, ?TreasuryAccount $account = null): array
    {
        $openingBalances = $this->balances($from->copy()->subDay());
        $opening = $account ? $openingBalances[$account->value] : array_sum($openingBalances);

        $running = $opening;
        $lines = $this->movements($from, $to, $account)
            ->sortBy([fn (array $a, array $b): int => $a['date'] <=> $b['date'], fn (array $a, array $b): int => $b['amount'] <=> $a['amount']])
            ->values()
            ->map(function (array $line) use (&$running): array {
                $running += $line['amount'];

                return [...$line, 'balance' => $running];
            });

        return [
            'opening' => $opening,
            'closing' => $running,
            'inflow' => (float) $lines->where('amount', '>', 0)->sum('amount'),
            'outflow' => (float) -$lines->where('amount', '<', 0)->sum('amount'),
            'lines' => $lines,
        ];
    }

    /**
     * @return Collection<int, array{date: CarbonInterface, account: TreasuryAccount, label: string, detail: string, amount: float, url: ?string, transfer: ?CashTransfer}>
     */
    private function movements(CarbonInterface $from, CarbonInterface $to, ?TreasuryAccount $account): Collection
    {
        $period = [$from->toDateString(), $to->toDateString()];
        $line = fn (CarbonInterface $date, TreasuryAccount $lineAccount, string $label, string $detail, float $amount, ?string $url = null, ?CashTransfer $transfer = null): array => [
            'date' => $date, 'account' => $lineAccount, 'label' => $label, 'detail' => $detail, 'amount' => $amount, 'url' => $url, 'transfer' => $transfer,
        ];

        $methods = collect(PaymentMethod::cases())->filter(fn (PaymentMethod $method): bool => $account === null || $method->account() === $account);

        $customerPayments = Payment::query()->with('order.customer')
            ->whereBetween('paid_at', $period)
            ->whereIn('method', $methods->map->value)
            ->get()
            ->map(fn (Payment $payment): array => $line(
                $payment->paid_at, $payment->method->account(), "Encaissement {$payment->order->reference}",
                $payment->order->customer->name.' · '.$payment->method->label(), (float) $payment->amount,
                route('admin.orders.show', $payment->order),
            ));

        $entries = CashEntry::query()
            ->whereBetween('entry_date', $period)
            ->when($account, fn (Builder $query) => $query->where('account', $account))
            ->get()
            ->map(fn (CashEntry $entry): array => $line(
                $entry->entry_date, $entry->account, $entry->label, $entry->category->label(),
                $entry->isIncome() ? (float) $entry->amount : -(float) $entry->amount,
                route('admin.accounting.entries.edit', $entry),
            ));

        $transfers = CashTransfer::query()
            ->whereBetween('transferred_at', $period)
            ->get()
            ->flatMap(function (CashTransfer $transfer) use ($line, $account): array {
                $label = "Virement {$transfer->from_account->label()} → {$transfer->to_account->label()}";
                $detail = $transfer->label ?? 'Virement interne';

                return array_values(array_filter([
                    $account === null || $account === $transfer->from_account
                        ? $line($transfer->transferred_at, $transfer->from_account, $label, $detail, -(float) $transfer->amount, null, $transfer) : null,
                    $account === null || $account === $transfer->to_account
                        ? $line($transfer->transferred_at, $transfer->to_account, $label, $detail, (float) $transfer->amount, null, $transfer) : null,
                ]));
            });

        $supplierPayments = SupplierPayment::query()->with(['supplier', 'arrival'])
            ->whereBetween('paid_at', $period)
            ->when($account, fn (Builder $query) => $query->where('account', $account))
            ->get()
            ->map(fn (SupplierPayment $payment): array => $line(
                $payment->paid_at, $payment->account, 'Paiement fournisseur',
                $payment->supplier->name.($payment->arrival ? ' · '.$payment->arrival->label : ''), -(float) $payment->amount,
                $payment->arrival ? route('admin.arrivals.show', $payment->arrival) : route('admin.accounting.suppliers'),
            ));

        $arrivalExpenses = ArrivalExpense::query()->with('arrival')
            ->whereBetween('spent_at', $period)
            ->when($account, fn (Builder $query) => $query->where('account', $account))
            ->get()
            ->map(fn (ArrivalExpense $expense): array => $line(
                $expense->spent_at, $expense->account, $expense->label, 'Frais d\'arrivage · '.$expense->arrival->label,
                -(float) $expense->amount, route('admin.arrivals.show', $expense->arrival),
            ));

        return collect()->concat($customerPayments)->concat($entries)->concat($transfers)->concat($supplierPayments)->concat($arrivalExpenses);
    }

    /**
     * @param  array<string, float>  $balances
     * @param  Builder<Model>  $query
     */
    private function addTotals(array &$balances, Builder $query, string $accountColumn, int $sign): void
    {
        $query->selectRaw("{$accountColumn} as account, sum(amount) as total")->groupBy($accountColumn)->toBase()->get()
            ->each(function ($row) use (&$balances, $sign): void {
                $balances[$row->account] += $sign * (float) $row->total;
            });
    }
}
