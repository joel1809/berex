<?php

namespace Tests\Feature;

use App\Enums\CashEntryCategory;
use App\Enums\TreasuryAccount;
use App\Models\Arrival;
use App\Models\ArrivalExpense;
use App\Models\Beneficiary;
use App\Models\CashEntry;
use App\Models\CashTransfer;
use App\Models\Customer;
use App\Models\ExpenseType;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Services\IncomeStatementService;
use App\Services\OrderService;
use App\Services\StockService;
use App\Services\TreasuryService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Put money on every account a month ago, so that the operations of a test do not overdraw them.
     */
    private function openAccounts(float $amount = 1000000): void
    {
        foreach (TreasuryAccount::cases() as $account) {
            CashEntry::factory()->income(CashEntryCategory::OpeningBalance)->create([
                'account' => $account, 'amount' => $amount, 'entry_date' => today()->subMonth(),
            ]);
        }
    }

    public function test_only_administrators_access_the_accounting(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get(route('admin.accounting.treasury'))->assertForbidden();
        $this->actingAs($manager)->post(route('admin.accounting.entries.store'), [])->assertForbidden();
        $this->actingAs($manager)->get(route('admin.accounting.suppliers'))->assertForbidden();
        $this->actingAs($manager)->delete(route('admin.accounting.supplier-payments.destroy', SupplierPayment::factory()->create()))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.accounting.treasury'))->assertOk();
    }

    public function test_a_period_starting_after_the_current_month_ends_with_its_own_month(): void
    {
        $this->travelTo('2027-05-20');

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.accounting.entries.index', ['du' => '2027-07-01']))
            ->assertOk()
            ->assertViewHas('to', fn (CarbonImmutable $to): bool => $to->toDateString() === '2027-07-31');
    }

    #[DataProvider('periodPages')]
    public function test_a_period_ending_before_it_starts_is_refused_with_an_explanation(string $routeName): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->followingRedirects()
            ->from(route($routeName))
            ->get(route($routeName, ['du' => '2027-05-20', 'au' => '2027-05-01']))
            ->assertOk()
            ->assertSeeText('Le formulaire contient des erreurs.')
            ->assertSeeText('date de fin');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function periodPages(): array
    {
        return [
            'treasury' => ['admin.accounting.treasury'],
            'expenses' => ['admin.accounting.entries.index'],
            'income statement' => ['admin.accounting.income-statement'],
        ];
    }

    public function test_balances_gather_every_money_movement_of_each_account(): void
    {
        $this->travelTo('2027-05-20');
        $admin = User::factory()->admin()->create();
        $order = $this->billedOrder($admin, total: 10000);
        $orderService = app(OrderService::class);
        $orderService->recordPayment($order, ['amount' => 6000, 'method' => 'especes', 'paid_at' => '2027-05-02'], $admin);
        $orderService->recordPayment($order, ['amount' => 4000, 'method' => 'virement', 'paid_at' => '2027-05-03'], $admin);
        CashEntry::factory()->income(CashEntryCategory::OpeningBalance)->create(['account' => TreasuryAccount::Bank, 'amount' => 100000, 'entry_date' => '2027-04-01']);
        CashEntry::factory()->create(['category' => CashEntryCategory::Rent, 'account' => TreasuryAccount::Bank, 'amount' => 30000, 'entry_date' => '2027-05-05']);
        CashTransfer::factory()->create(['from_account' => TreasuryAccount::Cash, 'to_account' => TreasuryAccount::Bank, 'amount' => 5000, 'transferred_at' => '2027-05-06']);
        SupplierPayment::factory()->create(['account' => TreasuryAccount::Bank, 'amount' => 20000, 'paid_at' => '2027-05-07']);
        ArrivalExpense::factory()->create(['account' => TreasuryAccount::MobileMoney, 'amount' => 2500, 'spent_at' => '2027-05-08']);
        CashEntry::factory()->create(['account' => TreasuryAccount::Cash, 'amount' => 999, 'entry_date' => '2027-06-01']);

        $treasury = app(TreasuryService::class);

        $this->assertSame(['caisse' => 1000.0, 'banque' => 59000.0, 'mobile_money' => -2500.0], $treasury->balances());

        $journal = $treasury->journal(CarbonImmutable::parse('2027-05-01'), CarbonImmutable::parse('2027-05-31'), TreasuryAccount::Bank);
        $this->assertSame(100000.0, $journal['opening']);
        $this->assertSame(9000.0, $journal['inflow']);
        $this->assertSame(50000.0, $journal['outflow']);
        $this->assertSame(59000.0, $journal['closing']);
        $this->assertCount(4, $journal['lines']);
        $this->assertSame(104000.0, $journal['lines']->first()['balance']);

        $this->actingAs($admin)->get(route('admin.accounting.treasury', ['du' => '2027-05-01', 'au' => '2027-05-31']))
            ->assertOk()
            ->assertSee('Encaissement '.$order->reference)
            ->assertSee('Virement Caisse → Banque');
    }

    public function test_the_income_statement_deducts_costs_and_leaves_out_owner_movements(): void
    {
        $this->travelTo('2027-05-20');
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        StockBatch::factory()->for($product)->create(['quantity' => 10, 'quantity_received' => 10, 'unit_cost' => 600, 'expires_at' => today()->addYear()]);
        $damaged = StockBatch::factory()->for($product)->create(['quantity' => 2, 'quantity_received' => 2, 'unit_cost' => 500, 'expires_at' => today()->addYears(3)]);
        $this->billedOrder($admin, product: $product, quantity: 10);
        app(StockService::class)->writeOff($damaged, 'Cartons abîmés', $admin);
        ArrivalExpense::factory()->create(['amount' => 300, 'spent_at' => '2027-05-04']);
        CashEntry::factory()->create(['category' => CashEntryCategory::Salaries, 'amount' => 1500, 'entry_date' => '2027-05-10']);
        CashEntry::factory()->create(['category' => CashEntryCategory::Rent, 'amount' => 500, 'entry_date' => '2027-05-01']);
        CashEntry::factory()->income()->create(['amount' => 200, 'entry_date' => '2027-05-12']);
        CashEntry::factory()->create(['category' => CashEntryCategory::OwnerWithdrawal, 'amount' => 50000, 'entry_date' => '2027-05-12']);
        CashEntry::factory()->income(CashEntryCategory::OwnerContribution)->create(['amount' => 80000, 'entry_date' => '2027-05-12']);
        CashEntry::factory()->create(['category' => CashEntryCategory::Rent, 'amount' => 500, 'entry_date' => '2027-04-01']);

        $statement = app(IncomeStatementService::class)->forPeriod(CarbonImmutable::parse('2027-05-01'), CarbonImmutable::parse('2027-05-31'));

        $this->assertSame(10000.0, $statement['revenue']);
        $this->assertSame(6000.0, $statement['costOfGoodsSold']);
        $this->assertSame(4000.0, $statement['grossMargin']);
        $this->assertSame(1000.0, $statement['stockLosses']);
        $this->assertSame(300.0, $statement['arrivalExpenses']);
        $this->assertSame(2000.0, $statement['totalOperatingExpenses']);
        $this->assertSame(CashEntryCategory::Salaries, $statement['operatingExpenses']->first()['category']);
        $this->assertSame(200.0, $statement['otherIncome']);
        $this->assertSame(900.0, $statement['netResult']);

        $this->actingAs($admin)->get(route('admin.accounting.income-statement', ['du' => '2027-05-01', 'au' => '2027-05-31']))
            ->assertOk()
            ->assertSee('Salaires')
            ->assertDontSee('Retrait de l');
    }

    public function test_the_income_statement_of_an_arrival_counts_only_its_own_goods_and_charges(): void
    {
        $this->travelTo('2027-05-20');
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        $arrival = Arrival::factory()->create(['number' => 1]);
        $otherArrival = Arrival::factory()->create(['number' => 2]);
        StockBatch::factory()->for($product)->for($arrival)->create(['quantity' => 6, 'quantity_received' => 6, 'unit_cost' => 600, 'expires_at' => today()->addYear()]);
        StockBatch::factory()->for($product)->for($otherArrival)->create(['quantity' => 4, 'quantity_received' => 4, 'unit_cost' => 700, 'expires_at' => today()->addYears(2)]);
        $damaged = StockBatch::factory()->for($arrival)->create(['quantity' => 2, 'quantity_received' => 2, 'unit_cost' => 500]);
        $otherDamaged = StockBatch::factory()->for($otherArrival)->create(['quantity' => 1, 'quantity_received' => 1, 'unit_cost' => 900]);
        $this->billedOrder($admin, product: $product, quantity: 10);
        app(StockService::class)->writeOff($damaged, 'Cartons abîmés', $admin);
        app(StockService::class)->writeOff($otherDamaged, 'Cartons abîmés', $admin);
        ArrivalExpense::factory()->for($arrival)->create(['amount' => 300, 'spent_at' => '2027-05-04']);
        ArrivalExpense::factory()->for($arrival)->create(['amount' => 5000, 'spent_at' => '2027-04-04']);
        ArrivalExpense::factory()->for($otherArrival)->create(['amount' => 800, 'spent_at' => '2027-05-04']);
        CashEntry::factory()->create(['category' => CashEntryCategory::Salaries, 'amount' => 1500, 'entry_date' => '2027-05-10']);
        CashEntry::factory()->income()->create(['amount' => 200, 'entry_date' => '2027-05-12']);

        $response = $this->actingAs($admin)->get(route('admin.accounting.income-statement', ['du' => '2027-05-01', 'au' => '2027-05-31', 'arrivage' => $arrival->id]));

        $response->assertOk()
            ->assertSee('Commande 1 – 2027 · du 01/05/2027 au 31/05/2027')
            ->assertSee("Résultat de l'arrivage")
            ->assertDontSee('− Salaires')
            ->assertDontSee('+ Autres recettes');
        $statement = $response->viewData('statement');
        $this->assertSame(6000.0, $statement['revenue']);
        $this->assertSame(3600.0, $statement['costOfGoodsSold']);
        $this->assertSame(1000.0, $statement['stockLosses']);
        $this->assertSame(300.0, $statement['arrivalExpenses']);
        $this->assertSame(0.0, $statement['totalOperatingExpenses']);
        $this->assertSame(0.0, $statement['otherIncome']);
        $this->assertSame(1100.0, $statement['netResult']);
    }

    public function test_the_income_statement_of_an_arrival_follows_corrected_orders_and_the_period(): void
    {
        $this->travelTo('2027-05-20');
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        $arrival = Arrival::factory()->create();
        StockBatch::factory()->for($product)->for($arrival)->create(['quantity' => 20, 'quantity_received' => 20, 'unit_cost' => 600]);
        $order = $this->billedOrder($admin, product: $product, quantity: 10);
        app(OrderService::class)->update($order, $order->customer, null, [['product_id' => $product->id, 'quantity' => 4]], [], $admin);
        $incomeStatement = app(IncomeStatementService::class);

        $may = $incomeStatement->forPeriod(CarbonImmutable::parse('2027-05-01'), CarbonImmutable::parse('2027-05-31'), $arrival);
        $april = $incomeStatement->forPeriod(CarbonImmutable::parse('2027-04-01'), CarbonImmutable::parse('2027-04-30'), $arrival);

        $this->assertSame(4000.0, $may['revenue']);
        $this->assertSame(2400.0, $may['costOfGoodsSold']);
        $this->assertSame(0.0, $april['revenue']);
        $this->assertSame(0.0, $april['netResult']);
    }

    public function test_an_expense_tied_to_an_arrival_counts_once_in_the_income_statement_among_the_arrival_expenses(): void
    {
        $this->travelTo('2027-05-20');
        $arrival = Arrival::factory()->create();
        $otherArrival = Arrival::factory()->create();
        ArrivalExpense::factory()->for($arrival)->create(['amount' => 300, 'spent_at' => '2027-05-04']);
        CashEntry::factory()->for($arrival)->create(['category' => CashEntryCategory::Transport, 'amount' => 700, 'entry_date' => '2027-05-05']);
        CashEntry::factory()->for($arrival)->create(['category' => CashEntryCategory::Transport, 'amount' => 9000, 'entry_date' => '2027-04-05']);
        CashEntry::factory()->for($otherArrival)->create(['category' => CashEntryCategory::Transport, 'amount' => 50, 'entry_date' => '2027-05-05']);
        CashEntry::factory()->create(['category' => CashEntryCategory::Transport, 'amount' => 20, 'entry_date' => '2027-05-05']);
        $incomeStatement = app(IncomeStatementService::class);

        $business = $incomeStatement->forPeriod(CarbonImmutable::parse('2027-05-01'), CarbonImmutable::parse('2027-05-31'));
        $ofArrival = $incomeStatement->forPeriod(CarbonImmutable::parse('2027-05-01'), CarbonImmutable::parse('2027-05-31'), $arrival);

        $this->assertSame(1050.0, $business['arrivalExpenses']);
        $this->assertSame(20.0, $business['totalOperatingExpenses']);
        $this->assertSame(-1070.0, $business['netResult']);
        $this->assertSame(1000.0, $ofArrival['arrivalExpenses']);
        $this->assertSame(-1000.0, $ofArrival['netResult']);
    }

    public function test_the_income_statement_of_an_unknown_arrival_returns_404(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.accounting.income-statement', ['arrivage' => 999]))
            ->assertNotFound();
    }

    public function test_a_supplier_who_was_paid_cannot_be_deleted(): void
    {
        $payment = SupplierPayment::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.suppliers.destroy', $payment->supplier))->assertSessionHas('error');

        $this->assertModelExists($payment->supplier);
    }

    public function test_a_supplier_with_arrivals_cannot_be_deleted(): void
    {
        $arrival = Arrival::factory()->create(['supplier_id' => Supplier::factory()->create()->id]);

        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.suppliers.destroy', $arrival->supplier))->assertSessionHas('error');

        $this->assertModelExists($arrival->supplier);
    }

    public function test_administrators_record_edit_and_delete_expenses(): void
    {
        $admin = User::factory()->admin()->create();
        $rent = ExpenseType::factory()->create(['name' => 'Loyer du magasin', 'category' => CashEntryCategory::Rent]);
        $landlord = Beneficiary::factory()->create(['name' => 'Propriétaire Magasin']);
        $this->openAccounts();

        $this->actingAs($admin)->post(route('admin.accounting.entries.store'), ['kind' => 'depense', 'expense_type_id' => 999, 'account' => 'caisse', 'label' => '', 'amount' => 0, 'entry_date' => today()->addDay()->toDateString()])
            ->assertSessionHasErrors(['expense_type_id', 'label', 'amount', 'entry_date']);

        $this->actingAs($admin)->post(route('admin.accounting.entries.store'), [
            'kind' => 'depense', 'expense_type_id' => $rent->id, 'beneficiary_id' => $landlord->id,
            'account' => 'banque', 'label' => 'Loyer de mai', 'amount' => 150000, 'entry_date' => today()->toDateString(),
        ])->assertRedirect(route('admin.accounting.entries.index', ['type' => 'depense']));

        $entry = CashEntry::query()->whereNotNull('expense_type_id')->sole();
        $this->assertSame(CashEntryCategory::Rent, $entry->category);
        $this->assertTrue($entry->expenseType->is($rent));
        $this->assertTrue($entry->beneficiary->is($landlord));
        $this->assertSame($admin->id, $entry->recorded_by);

        $this->actingAs($admin)->get(route('admin.accounting.entries.index', ['type' => 'depense']))->assertOk()
            ->assertSee('<title>Mes dépenses |', false)->assertSee('Loyer de mai')->assertSee('Propriétaire Magasin');
        $this->actingAs($admin)->get(route('admin.accounting.entries.edit', $entry))->assertOk();
        $this->actingAs($admin)->put(route('admin.accounting.entries.update', $entry), [
            'kind' => 'depense', 'expense_type_id' => $rent->id, 'beneficiary_id' => '',
            'account' => 'caisse', 'label' => 'Loyer de mai', 'amount' => 160000, 'entry_date' => today()->toDateString(),
        ])->assertSessionHas('success');
        $entry->refresh();
        $this->assertSame('160000.00', $entry->amount);
        $this->assertNull($entry->beneficiary_id);

        $this->actingAs($admin)->delete(route('admin.accounting.entries.destroy', $entry))->assertSessionHas('success');
        $this->assertModelMissing($entry);
    }

    public function test_an_expense_can_be_tied_to_an_arrival_then_released(): void
    {
        $admin = User::factory()->admin()->create();
        $transport = ExpenseType::factory()->create(['category' => CashEntryCategory::Transport]);
        $arrival = Arrival::factory()->archived()->create(['year' => 2027, 'number' => 4]);
        $this->openAccounts();
        $expense = ['kind' => 'depense', 'expense_type_id' => $transport->id, 'account' => 'caisse', 'label' => 'Camion Douala', 'amount' => 25000, 'entry_date' => today()->toDateString()];

        $this->actingAs($admin)->get(route('admin.accounting.entries.create'))->assertOk()->assertSee('Commande 4 – 2027');
        $this->actingAs($admin)->post(route('admin.accounting.entries.store'), [...$expense, 'arrival_id' => $arrival->id])
            ->assertRedirect(route('admin.accounting.entries.index', ['type' => 'depense']));

        $entry = CashEntry::query()->whereNotNull('expense_type_id')->sole();
        $this->assertTrue($entry->arrival->is($arrival));
        $this->actingAs($admin)->get(route('admin.accounting.entries.edit', $entry))->assertOk()
            ->assertSee('<option value="'.$arrival->id.'" selected>Commande 4 – 2027', false);
        $this->actingAs($admin)->get(route('admin.accounting.treasury'))->assertOk()->assertSee('Transport & déplacements · Commande 4 – 2027');

        $this->actingAs($admin)->put(route('admin.accounting.entries.update', $entry), [...$expense, 'arrival_id' => ''])->assertSessionHas('success');
        $this->assertNull($entry->refresh()->arrival_id);
    }

    public function test_an_expense_cannot_be_tied_to_an_unknown_arrival(): void
    {
        $this->openAccounts();

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.accounting.entries.store'), [
            'kind' => 'depense', 'expense_type_id' => ExpenseType::factory()->create()->id, 'arrival_id' => 999,
            'account' => 'caisse', 'label' => 'Camion Douala', 'amount' => 25000, 'entry_date' => today()->toDateString(),
        ])->assertSessionHasErrors('arrival_id');

        $this->assertDatabaseMissing('cash_entries', ['label' => 'Camion Douala']);
    }

    public function test_an_owner_withdrawal_cannot_be_tied_to_an_arrival(): void
    {
        $withdrawal = ExpenseType::factory()->create(['category' => CashEntryCategory::OwnerWithdrawal]);
        $this->openAccounts();

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.accounting.entries.store'), [
            'kind' => 'depense', 'expense_type_id' => $withdrawal->id, 'arrival_id' => Arrival::factory()->create()->id,
            'account' => 'caisse', 'label' => 'Dotation parent', 'amount' => 25000, 'entry_date' => today()->toDateString(),
        ])->assertSessionHasErrors(['arrival_id' => 'Ce type de charges ne compte pas dans le résultat : la dépense ne peut pas être liée à un arrivage.']);

        $this->assertDatabaseMissing('cash_entries', ['label' => 'Dotation parent']);
    }

    /**
     * Browsers count the steps of a number input from its minimum: a minimum of 0.01 with a step of 1 refuses 5000.
     */
    public function test_the_expense_amount_field_accepts_whole_amounts(): void
    {
        config(['berex.currency_decimals' => 0]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.accounting.entries.create', ['type' => 'depense']))
            ->assertOk()
            ->assertSee('step="1" min="1"', false)
            ->assertDontSee('min="0.01"', false);
    }

    public function test_a_receipt_takes_an_income_category_and_neither_type_of_charges_nor_arrival(): void
    {
        $admin = User::factory()->admin()->create();
        $expenseType = ExpenseType::factory()->create();
        $receipt = ['kind' => 'recette', 'account' => 'caisse', 'label' => 'Apport', 'amount' => 50000, 'entry_date' => today()->toDateString()];

        $this->actingAs($admin)->post(route('admin.accounting.entries.store'), [...$receipt, 'category' => 'loyer'])
            ->assertSessionHasErrors('category');

        $this->actingAs($admin)->post(route('admin.accounting.entries.store'), [...$receipt, 'category' => 'apport', 'expense_type_id' => $expenseType->id, 'arrival_id' => Arrival::factory()->create()->id])
            ->assertRedirect(route('admin.accounting.entries.index', ['type' => 'recette']));

        $entry = CashEntry::query()->sole();
        $this->assertSame(CashEntryCategory::OwnerContribution, $entry->category);
        $this->assertNull($entry->expense_type_id);
        $this->assertNull($entry->arrival_id);
    }

    public function test_expenses_are_listed_apart_from_receipts_and_filtered_by_type_and_beneficiary(): void
    {
        $admin = User::factory()->admin()->create();
        $salaries = ExpenseType::factory()->create(['category' => CashEntryCategory::Salaries]);
        $isaac = Beneficiary::factory()->create(['name' => 'Isaac']);
        CashEntry::factory()->create(['label' => 'Salaire Isaac', 'category' => CashEntryCategory::Salaries, 'expense_type_id' => $salaries->id, 'beneficiary_id' => $isaac->id]);
        CashEntry::factory()->create(['label' => 'Loyer de juin']);
        CashEntry::factory()->income()->create(['label' => 'Apport de juin']);

        $this->actingAs($admin)->get(route('admin.accounting.entries.index', ['type' => 'depense']))
            ->assertSee('Salaire Isaac')->assertSee('Loyer de juin')->assertDontSee('Apport de juin');
        $this->actingAs($admin)->get(route('admin.accounting.entries.index', ['type' => 'recette']))
            ->assertSee('<title>Entrées de caisse |', false)->assertSee('Apport de juin')->assertDontSee('Loyer de juin');
        $this->actingAs($admin)->get(route('admin.accounting.entries.index', ['type' => 'depense', 'expense_type' => $salaries->id]))
            ->assertSee('Salaire Isaac')->assertDontSee('Loyer de juin');
        $this->actingAs($admin)->get(route('admin.accounting.entries.index', ['type' => 'depense', 'beneficiary' => $isaac->id]))
            ->assertSee('Salaire Isaac')->assertDontSee('Loyer de juin');
    }

    public function test_expenses_are_filtered_by_arrival(): void
    {
        $arrival = Arrival::factory()->create(['year' => 2027, 'number' => 4]);
        CashEntry::factory()->for($arrival)->create(['label' => 'Camion Douala']);
        CashEntry::factory()->for(Arrival::factory())->create(['label' => 'Transitaire Kribi']);
        CashEntry::factory()->create(['label' => 'Loyer de juin']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.accounting.entries.index', ['type' => 'depense', 'arrival' => $arrival->id]))
            ->assertOk()
            ->assertSee('Camion Douala')
            ->assertSee('<a href="'.route('admin.arrivals.show', $arrival).'">Commande 4 – 2027</a>', false)
            ->assertDontSee('Transitaire Kribi')
            ->assertDontSee('Loyer de juin');
    }

    public function test_the_charges_entered_on_arrivals_are_listed_with_the_expenses(): void
    {
        $admin = User::factory()->admin()->create();
        $arrival = Arrival::factory()->create(['year' => 2027, 'number' => 4]);
        $customs = ExpenseType::factory()->create(['name' => 'Douane']);
        ArrivalExpense::factory()->for($arrival)->for($customs)->create(['label' => 'Transitaire Kribi', 'amount' => 300]);
        CashEntry::factory()->for($arrival)->create(['label' => 'Camion Douala', 'amount' => 700]);
        CashEntry::factory()->create(['label' => 'Loyer de juin', 'amount' => 2000]);
        CashEntry::factory()->income()->create(['label' => 'Apport de juin', 'amount' => 50]);

        $expenses = $this->actingAs($admin)->get(route('admin.accounting.entries.index', ['type' => 'depense']));
        $receipts = $this->actingAs($admin)->get(route('admin.accounting.entries.index', ['type' => 'recette']));
        $everything = $this->actingAs($admin)->get(route('admin.accounting.entries.index'));

        $expenses->assertOk()
            ->assertSeeInOrder(['Transitaire Kribi', 'Commande 4 – 2027', 'Douane'])
            ->assertSee(route('admin.arrivals.show', $arrival).'#charges')
            ->assertViewHas('expenseTotal', 3000.0)
            ->assertViewHas('operations', fn (LengthAwarePaginator $operations): bool => $operations->total() === 3);
        $receipts->assertOk()->assertSee('Apport de juin')->assertDontSee('Transitaire Kribi');
        $everything->assertOk()->assertSee('Apport de juin')->assertSee('Transitaire Kribi');
    }

    public function test_an_arrival_charge_recorded_before_types_existed_is_listed_as_an_arrival_cost(): void
    {
        ArrivalExpense::factory()->create(['expense_type_id' => null, 'label' => 'Manutention au port']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.accounting.entries.index', ['type' => 'depense']))
            ->assertOk()
            ->assertSeeInOrder(['Manutention au port', "Frais d'arrivage"]);
    }

    /**
     * @param  array<string, string>  $filters
     */
    #[DataProvider('arrivalChargeFilters')]
    public function test_the_filters_of_the_expenses_apply_to_the_arrival_charges(array $filters, bool $isListed): void
    {
        $customs = ExpenseType::factory()->create(['id' => 901, 'category' => CashEntryCategory::Taxes]);
        ExpenseType::factory()->create(['id' => 902]);
        Beneficiary::factory()->create(['id' => 903]);
        ArrivalExpense::factory()->for(Arrival::factory()->state(['id' => 904]))->for($customs)->create(['label' => 'Transitaire Kribi']);
        Arrival::factory()->create(['id' => 905]);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.accounting.entries.index', $filters));

        $response->assertOk()->assertViewHas('operations', fn (LengthAwarePaginator $operations): bool => $operations->total() === ($isListed ? 1 : 0));
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: bool}>
     */
    public static function arrivalChargeFilters(): array
    {
        return [
            'its type of charges' => [['type' => 'depense', 'expense_type' => '901'], true],
            'another type of charges' => [['type' => 'depense', 'expense_type' => '902'], false],
            'its arrival' => [['type' => 'depense', 'arrival' => '904'], true],
            'another arrival' => [['type' => 'depense', 'arrival' => '905'], false],
            'the category of its type' => [['category' => 'impots_taxes'], true],
            'another category' => [['category' => 'loyer'], false],
            'a word of its label' => [['type' => 'depense', 'q' => 'Kribi'], true],
            'a word it does not have' => [['type' => 'depense', 'q' => 'Douala'], false],
            'a beneficiary, which it never has' => [['type' => 'depense', 'beneficiary' => '903'], false],
            'another period' => [['type' => 'depense', 'du' => '2020-01-01', 'au' => '2020-01-31'], false],
        ];
    }

    public function test_expenses_and_arrival_charges_are_sorted_together_by_date_across_pages(): void
    {
        $this->travelTo('2027-05-28');
        $admin = User::factory()->admin()->create();
        $arrival = Arrival::factory()->create();
        foreach (range(1, 11) as $number) {
            CashEntry::factory()->create(['label' => "Dépense {$number}", 'entry_date' => today()->startOfMonth()->addDays($number * 2 - 1)]);
            ArrivalExpense::factory()->for($arrival)->create(['label' => "Charge {$number}", 'spent_at' => today()->startOfMonth()->addDays($number * 2)]);
        }
        $labels = fn (LengthAwarePaginator $operations): array => array_column($operations->items(), 'label');

        $firstPage = $this->actingAs($admin)->get(route('admin.accounting.entries.index', ['type' => 'depense']))->assertOk()->viewData('operations');
        $secondPage = $this->actingAs($admin)->get(route('admin.accounting.entries.index', ['type' => 'depense', 'page' => 2]))->assertOk()->viewData('operations');

        $this->assertSame(22, $firstPage->total());
        $this->assertCount(20, $firstPage->items());
        $this->assertSame(['Charge 11', 'Dépense 11', 'Charge 10', 'Dépense 10'], array_slice($labels($firstPage), 0, 4));
        $this->assertSame(['Charge 1', 'Dépense 1'], $labels($secondPage));
    }

    public function test_a_transfer_must_go_to_another_account(): void
    {
        $admin = User::factory()->admin()->create();
        $this->openAccounts();

        $this->actingAs($admin)->post(route('admin.accounting.transfers.store'), ['from_account' => 'caisse', 'to_account' => 'caisse', 'amount' => 1000, 'transferred_at' => today()->toDateString()])
            ->assertSessionHasErrors('to_account');

        $this->actingAs($admin)->post(route('admin.accounting.transfers.store'), ['from_account' => 'caisse', 'to_account' => 'banque', 'amount' => 1000, 'transferred_at' => today()->toDateString()])
            ->assertSessionHas('success');

        $transfer = CashTransfer::query()->sole();
        $this->actingAs($admin)->delete(route('admin.accounting.transfers.destroy', $transfer))->assertSessionHas('success');
        $this->assertModelMissing($transfer);
    }

    /**
     * A validated sale of the given quantity, dated 2 May 2027.
     */
    private function billedOrder(User $user, ?Product $product = null, int $quantity = 10, int $total = 10000): Order
    {
        if ($product === null) {
            $product = Product::factory()->create(['unit_price' => $total / $quantity]);
            StockBatch::factory()->for($product)->create(['quantity' => $quantity, 'quantity_received' => $quantity]);
        }

        $orderService = app(OrderService::class);
        $order = $orderService->create(Customer::factory()->create(), null, $user, [['product_id' => $product->id, 'quantity' => $quantity]], ['ordered_at' => '2027-05-02']);
        $orderService->validate($order, $user);

        return $order->refresh();
    }
}
