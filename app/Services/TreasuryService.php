<?php

namespace App\Services;

use App\Enums\CashEntryCategory;
use App\Enums\PaymentMethod;
use App\Enums\TreasuryAccount;
use App\Exceptions\BusinessRuleException;
use App\Models\ArrivalExpense;
use App\Models\CashEntry;
use App\Models\CashTransfer;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\SupplierPayment;
use App\Support\Money;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
        $before = ($until ?? today())->copy()->addDay()->toDateString();

        Payment::query()->where('paid_at', '<', $before)
            ->selectRaw('method, sum(amount) as total')->groupBy('method')->toBase()->get()
            ->each(function ($row) use (&$balances): void {
                $balances[PaymentMethod::from($row->method)->account()->value] += (float) $row->total;
            });

        CashEntry::query()->where('entry_date', '<', $before)
            ->selectRaw('account, category, sum(amount) as total')->groupBy('account', 'category')->toBase()->get()
            ->each(function ($row) use (&$balances): void {
                $sign = CashEntryCategory::from($row->category)->isIncome() ? 1 : -1;
                $balances[$row->account] += $sign * (float) $row->total;
            });

        $this->addTotals($balances, CashTransfer::query()->where('transferred_at', '<', $before), 'to_account', 1);
        $this->addTotals($balances, CashTransfer::query()->where('transferred_at', '<', $before), 'from_account', -1);
        $this->addTotals($balances, SupplierPayment::query()->where('paid_at', '<', $before), 'account', -1);
        $this->addTotals($balances, ArrivalExpense::query()->where('spent_at', '<', $before), 'account', -1);

        return $balances;
    }

    /**
     * Make the operations that take money out of the accounts wait for each other until the current transaction ends:
     * two of them checked at the same moment could each find enough money and overdraw the account together.
     * Must come first in the transaction, since MySQL keeps showing the balances as they were at its first read.
     */
    public function lock(): void
    {
        Setting::query()->where('key', Setting::TREASURY_LOCK)->lockForUpdate()->first();
    }

    /**
     * Run an operation that lowers the money of some accounts, and refuse it if it overdraws one of them
     * on any day from the given date onwards: money cannot leave an account before it came in.
     * An account that was already overdrawn (history entered without its opening balance) only blocks
     * operations that make its overdraft worse.
     *
     * @template TResult
     *
     * @param  array<int, array{0: TreasuryAccount, 1: CarbonInterface|string}>  $accountsFrom  each account lowered, with the date from which it is lowered
     * @param  Closure(): TResult  $operation
     * @return TResult
     */
    public function withoutOverdraft(array $accountsFrom, Closure $operation): mixed
    {
        $earliestDates = [];

        foreach ($accountsFrom as [$account, $date]) {
            $date = Carbon::parse($date)->toDateString();
            $earliestDates[$account->value] = min($earliestDates[$account->value] ?? $date, $date);
        }

        return DB::transaction(function () use ($earliestDates, $operation): mixed {
            $this->lock();
            $lowestBefore = $this->lowestBalances($earliestDates);
            $result = $operation();

            foreach ($this->lowestBalances($earliestDates) as $account => $lowest) {
                if ($lowest < -0.001 && $lowest < $lowestBefore[$account] - 0.001) {
                    throw new BusinessRuleException(sprintf(
                        'Solde insuffisant : le compte %s passerait à %s. Enregistrez d\'abord l\'argent qui y entre (solde d\'ouverture, apport, virement…).',
                        TreasuryAccount::from($account)->label(),
                        Money::format($lowest),
                    ));
                }
            }

            return $result;
        });
    }

    /**
     * Lowest end-of-day balance of the account from the given day to its last movement.
     */
    public function lowestBalanceFrom(TreasuryAccount $account, CarbonInterface $from): float
    {
        $balance = $this->balances($from->copy()->subDay())[$account->value];
        $lowest = null;

        foreach ($this->dailyNetFlows($account, $from) as $netFlow) {
            $balance += $netFlow;
            $lowest = min($lowest ?? $balance, $balance);
        }

        return $lowest ?? $balance;
    }

    /**
     * @param  array<string, string>  $earliestDates  first day to watch, by account value
     * @return array<string, float> lowest balance, by account value
     */
    private function lowestBalances(array $earliestDates): array
    {
        return collect($earliestDates)
            ->map(fn (string $date, string $account): float => $this->lowestBalanceFrom(TreasuryAccount::from($account), Carbon::parse($date)))
            ->all();
    }

    /**
     * Money in minus money out of the account for each day from the given one, oldest first.
     *
     * @return array<string, float> keyed by date (Y-m-d)
     */
    private function dailyNetFlows(TreasuryAccount $account, CarbonInterface $from): array
    {
        $since = $from->toDateString();
        $flows = [];
        $add = function (Builder $query, string $dateColumn, int $sign) use (&$flows, $since): void {
            $query->where($dateColumn, '>=', $since)
                ->selectRaw("{$dateColumn} as day, sum(amount) as total")->groupBy($dateColumn)->toBase()->get()
                ->each(function ($row) use (&$flows, $sign): void {
                    $day = substr((string) $row->day, 0, 10);
                    $flows[$day] = ($flows[$day] ?? 0.0) + $sign * (float) $row->total;
                });
        };
        $methods = collect(PaymentMethod::cases())->filter(fn (PaymentMethod $method): bool => $method->account() === $account)->map->value->all();
        $values = fn (array $categories): array => array_map(fn (CashEntryCategory $category): string => $category->value, $categories);

        $add(Payment::query()->whereIn('method', $methods), 'paid_at', 1);
        $add(CashEntry::query()->where('account', $account)->whereIn('category', $values(CashEntryCategory::incomes())), 'entry_date', 1);
        $add(CashEntry::query()->where('account', $account)->whereIn('category', $values(CashEntryCategory::expenses())), 'entry_date', -1);
        $add(CashTransfer::query()->where('to_account', $account), 'transferred_at', 1);
        $add(CashTransfer::query()->where('from_account', $account), 'transferred_at', -1);
        $add(SupplierPayment::query()->where('account', $account), 'paid_at', -1);
        $add(ArrivalExpense::query()->where('account', $account), 'spent_at', -1);

        ksort($flows);

        return $flows;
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

        $entries = CashEntry::query()->with('arrival')
            ->whereBetween('entry_date', $period)
            ->when($account, fn (Builder $query) => $query->where('account', $account))
            ->get()
            ->map(fn (CashEntry $entry): array => $line(
                $entry->entry_date, $entry->account, $entry->label,
                $entry->category->label().($entry->arrival ? ' · '.$entry->arrival->label : ''),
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
                ($payment->supplier?->name ?? 'Fournisseur non précisé').($payment->arrival ? ' · '.$payment->arrival->label : ''), -(float) $payment->amount,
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
