<?php

namespace Tests\Feature;

use App\Enums\CashEntryCategory;
use App\Enums\TreasuryAccount;
use App\Models\Arrival;
use App\Models\CashEntry;
use App\Models\CashTransfer;
use App\Models\ExpenseType;
use App\Models\Supplier;
use App\Models\User;
use App\Services\TreasuryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Money cannot leave an account before it came in: no operation may overdraw an account on any day.
 */
class TreasuryOverdraftTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function deposit(TreasuryAccount $account, float $amount, int $daysAgo): CashEntry
    {
        return CashEntry::factory()->income(CashEntryCategory::OpeningBalance)->create([
            'account' => $account, 'amount' => $amount, 'entry_date' => today()->subDays($daysAgo),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function expense(float $amount, int $daysAgo, string $account = 'caisse'): array
    {
        return [
            'kind' => 'depense', 'expense_type_id' => ExpenseType::factory()->create()->id, 'account' => $account,
            'label' => 'Carburant', 'amount' => $amount, 'entry_date' => today()->subDays($daysAgo)->toDateString(),
        ];
    }

    public function test_a_transfer_from_an_empty_account_is_refused(): void
    {
        $this->actingAs($this->admin)->post(route('admin.accounting.transfers.store'), [
            'from_account' => 'caisse', 'to_account' => 'banque', 'amount' => 5000, 'transferred_at' => today()->toDateString(),
        ])->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Solde insuffisant') && str_contains($message, 'Caisse'));

        $this->assertDatabaseCount('cash_transfers', 0);
    }

    public function test_an_expense_is_accepted_up_to_the_balance_and_refused_beyond(): void
    {
        $this->deposit(TreasuryAccount::Cash, 10000, 3);

        $this->actingAs($this->admin)->post(route('admin.accounting.entries.store'), $this->expense(10000, 0))->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.accounting.entries.store'), $this->expense(1, 0))->assertSessionHas('error');

        $this->assertSame(0.0, app(TreasuryService::class)->balances()[TreasuryAccount::Cash->value]);
    }

    public function test_an_expense_cannot_be_dated_before_the_money_came_in(): void
    {
        $this->deposit(TreasuryAccount::Cash, 10000, 1);

        $this->actingAs($this->admin)->post(route('admin.accounting.entries.store'), $this->expense(5000, 5))->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('admin.accounting.entries.store'), $this->expense(5000, 1))->assertSessionHas('success');
    }

    public function test_a_backdated_expense_cannot_overdraw_a_later_day(): void
    {
        $this->deposit(TreasuryAccount::Cash, 10000, 10);
        $this->actingAs($this->admin)->post(route('admin.accounting.entries.store'), $this->expense(8000, 2))->assertSessionHas('success');
        $this->deposit(TreasuryAccount::Cash, 50000, 0);

        $this->actingAs($this->admin)->post(route('admin.accounting.entries.store'), $this->expense(5000, 5))
            ->assertSessionHas('error');
        $this->assertSame(1, CashEntry::query()->whereNotNull('expense_type_id')->count());
    }

    public function test_money_already_spent_cannot_be_taken_back(): void
    {
        $deposit = $this->deposit(TreasuryAccount::Cash, 10000, 3);
        $this->actingAs($this->admin)->post(route('admin.accounting.transfers.store'), [
            'from_account' => 'caisse', 'to_account' => 'banque', 'amount' => 6000, 'transferred_at' => today()->subDays(2)->toDateString(),
        ])->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.accounting.entries.store'), $this->expense(6000, 1, 'banque'))->assertSessionHas('success');

        $this->actingAs($this->admin)->delete(route('admin.accounting.entries.destroy', $deposit))->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('admin.accounting.transfers.destroy', CashTransfer::query()->sole()))->assertSessionHas('error');

        $this->assertModelExists($deposit);
        $this->assertDatabaseCount('cash_transfers', 1);
    }

    public function test_an_expense_cannot_be_moved_to_an_account_without_money(): void
    {
        $this->deposit(TreasuryAccount::Cash, 10000, 3);
        $this->actingAs($this->admin)->post(route('admin.accounting.entries.store'), $this->expense(4000, 0))->assertSessionHas('success');
        $entry = CashEntry::query()->whereNotNull('expense_type_id')->sole();

        $this->actingAs($this->admin)->put(route('admin.accounting.entries.update', $entry), [...$this->expense(4000, 0, 'banque'), 'expense_type_id' => $entry->expense_type_id])
            ->assertSessionHas('error');
        $this->assertSame(TreasuryAccount::Cash, $entry->refresh()->account);

        $this->actingAs($this->admin)->put(route('admin.accounting.entries.update', $entry), [...$this->expense(3000, 0), 'expense_type_id' => $entry->expense_type_id])
            ->assertSessionHas('success');
        $this->assertSame('3000.00', $entry->refresh()->amount);
    }

    public function test_supplier_payments_and_arrival_expenses_need_money_on_the_account(): void
    {
        $arrival = Arrival::factory()->create(['supplier_id' => Supplier::factory()->create()->id]);
        $customs = ExpenseType::factory()->create();
        $refusedForLackOfMoney = fn (string $message): bool => str_contains($message, 'Solde insuffisant');

        $this->actingAs($this->admin)->post(route('admin.accounting.supplier-payments.store'), [
            'arrival_id' => $arrival->id, 'account' => 'banque', 'amount' => 30000, 'paid_at' => today()->toDateString(),
        ])->assertSessionHas('error', $refusedForLackOfMoney);
        $this->actingAs($this->admin)->post(route('admin.arrivals.expenses.store', $arrival), [
            'expense_type_id' => $customs->id, 'amount' => 18000, 'account' => 'banque', 'spent_at' => today()->toDateString(),
        ])->assertSessionHas('error', $refusedForLackOfMoney);

        $this->deposit(TreasuryAccount::Bank, 50000, 1);

        $this->actingAs($this->admin)->post(route('admin.accounting.supplier-payments.store'), [
            'arrival_id' => $arrival->id, 'account' => 'banque', 'amount' => 30000, 'paid_at' => today()->toDateString(),
        ])->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.arrivals.expenses.store', $arrival), [
            'expense_type_id' => $customs->id, 'amount' => 18000, 'account' => 'banque', 'spent_at' => today()->toDateString(),
        ])->assertSessionHas('success');
    }

    public function test_an_account_already_overdrawn_can_still_be_put_right(): void
    {
        $overdraft = CashEntry::factory()->create(['account' => TreasuryAccount::Cash, 'amount' => 5000, 'entry_date' => today()->subDays(2)]);

        $this->actingAs($this->admin)->post(route('admin.accounting.entries.store'), $this->expense(1000, 0))->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('admin.accounting.entries.destroy', $overdraft))->assertSessionHas('success');
    }
}
