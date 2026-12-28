<?php

namespace Tests\Feature;

use App\Enums\CashEntryCategory;
use App\Enums\TreasuryAccount;
use App\Models\Arrival;
use App\Models\ArrivalExpense;
use App\Models\CashEntry;
use App\Models\Customer;
use App\Models\ExpenseType;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Services\ArrivalService;
use App\Services\OrderService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ArrivalTest extends TestCase
{
    use RefreshDatabase;

    private function deposit(TreasuryAccount $account, float $amount): void
    {
        CashEntry::factory()->income(CashEntryCategory::OpeningBalance)->create(['account' => $account, 'amount' => $amount, 'entry_date' => today()->subMonth()]);
    }

    public function test_arrivals_are_numbered_from_one_each_year(): void
    {
        $this->travelTo('2027-03-10');
        $manager = User::factory()->manager()->create();
        Arrival::factory()->create(['year' => 2026, 'number' => 7]);
        Arrival::factory()->create(['year' => 2027, 'number' => 1]);

        $response = $this->actingAs($manager)->post(route('admin.arrivals.store'), [
            'account' => 'banque',
            'supplier_id' => Supplier::factory()->create()->id,
            'ordered_at' => '2027-02-15',
            'received_at' => '2027-03-01',
        ]);

        $arrival = Arrival::query()->latest('id')->first();
        $response->assertRedirect(route('admin.arrivals.show', $arrival));
        $this->assertSame(2027, $arrival->year);
        $this->assertSame(2, $arrival->number);
        $this->assertSame('Commande 2 – 2027', $arrival->label);
        $this->assertSame($manager->id, $arrival->created_by);
    }

    public function test_several_products_can_be_received_when_creating_an_arrival(): void
    {
        $manager = User::factory()->manager()->create();
        $supplier = Supplier::factory()->create();
        $alcohol = Product::factory()->create();
        $gloves = Product::factory()->create();
        $this->deposit(TreasuryAccount::Bank, 75000);

        $response = $this->actingAs($manager)->post(route('admin.arrivals.store'), [
            'account' => 'banque',
            'supplier_id' => $supplier->id,
            'received_at' => today()->toDateString(),
            'items' => [
                ['product_id' => $alcohol->id, 'lot_number' => 'ALC-01', 'quantity' => 40, 'expires_at' => today()->addYear()->toDateString(), 'unit_cost' => 1500],
                ['product_id' => $gloves->id, 'lot_number' => 'GNT-07', 'quantity' => 200, 'unit_cost' => 75],
            ],
        ]);

        $arrival = Arrival::query()->sole();
        $response->assertRedirect(route('admin.arrivals.show', $arrival));
        $this->assertSame(2, $arrival->batches()->count());
        $this->assertSame(40, $alcohol->refresh()->stock_quantity);
        $this->assertSame(200, $gloves->refresh()->stock_quantity);

        $gloveLot = $gloves->batches()->sole();
        $this->assertSame($arrival->id, $gloveLot->arrival_id);
        $this->assertSame($supplier->id, $gloveLot->supplier_id);
        $this->assertSame('GNT-07', $gloveLot->lot_number);
        $this->assertSame(200, $gloveLot->quantity_received);
        $this->assertSame(today()->toDateString(), $gloveLot->received_at->toDateString());
    }

    public function test_an_invalid_product_line_creates_neither_the_arrival_nor_any_lot(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->manager()->create())->post(route('admin.arrivals.store'), [
            'account' => 'banque',
            'received_at' => today()->toDateString(),
            'items' => [
                ['product_id' => $product->id, 'lot_number' => 'OK-1', 'quantity' => 10],
                ['product_id' => $product->id, 'lot_number' => '', 'quantity' => 0],
            ],
        ])->assertSessionHasErrors(['items.1.lot_number', 'items.1.quantity']);

        $this->assertDatabaseCount('arrivals', 0);
        $this->assertDatabaseCount('stock_batches', 0);
    }

    public function test_charges_can_be_entered_when_creating_an_arrival(): void
    {
        $manager = User::factory()->manager()->create();
        $transport = ExpenseType::factory()->create(['name' => 'Transport de marchandises', 'category' => CashEntryCategory::Transport]);
        $taxes = ExpenseType::factory()->create(['name' => 'Impôts & taxes', 'category' => CashEntryCategory::Taxes]);
        $this->deposit(TreasuryAccount::Cash, 100000);

        $this->actingAs($manager)->get(route('admin.arrivals.create'))->assertOk()
            ->assertSee('Ajouter une charge')->assertSee('Transport de marchandises');
        $response = $this->actingAs($manager)->post(route('admin.arrivals.store'), [
            'account' => 'banque',
            'received_at' => today()->toDateString(),
            'expenses' => [
                0 => ['expense_type_id' => $transport->id, 'label' => '', 'amount' => 60000, 'account' => 'caisse', 'spent_at' => today()->toDateString()],
                3 => ['expense_type_id' => $taxes->id, 'label' => 'Douane', 'amount' => 40000, 'account' => 'caisse', 'spent_at' => today()->toDateString()],
            ],
        ]);

        $arrival = Arrival::query()->sole();
        $response->assertRedirect(route('admin.arrivals.show', $arrival))
            ->assertSessionHas('success', "{$arrival->label} créée avec 2 charge(s). Ajoutez maintenant les produits reçus.");
        $this->assertSame(
            [[$transport->id, 'Transport de marchandises', '60000.00'], [$taxes->id, 'Douane', '40000.00']],
            $arrival->expenses()->orderBy('id')->get()->map(fn (ArrivalExpense $expense): array => [$expense->expense_type_id, $expense->label, $expense->amount])->all(),
        );
    }

    public function test_charges_exceeding_the_balance_create_neither_the_arrival_nor_its_lots(): void
    {
        $transport = ExpenseType::factory()->create(['category' => CashEntryCategory::Transport]);
        $charge = ['expense_type_id' => $transport->id, 'amount' => 30000, 'account' => 'caisse', 'spent_at' => today()->toDateString()];
        $this->deposit(TreasuryAccount::Cash, 50000);

        $this->actingAs(User::factory()->manager()->create())->post(route('admin.arrivals.store'), [
            'account' => 'banque',
            'received_at' => today()->toDateString(),
            'items' => [['product_id' => Product::factory()->create()->id, 'lot_number' => 'L-1', 'quantity' => 5]],
            'expenses' => [$charge, $charge],
        ])->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Solde insuffisant'));

        $this->assertDatabaseCount('arrivals', 0);
        $this->assertDatabaseCount('stock_batches', 0);
        $this->assertDatabaseCount('arrival_expenses', 0);
    }

    public function test_an_invalid_charge_is_refused_and_shown_again_with_a_new_arrival(): void
    {
        $manager = User::factory()->manager()->create();
        $withdrawal = ExpenseType::factory()->create(['category' => CashEntryCategory::OwnerWithdrawal]);

        $this->actingAs($manager)->from(route('admin.arrivals.create'))->followingRedirects()->post(route('admin.arrivals.store'), [
            'account' => 'banque',
            'received_at' => today()->toDateString(),
            'expenses' => [2 => ['expense_type_id' => $withdrawal->id, 'label' => 'Camion Douala', 'amount' => 0, 'account' => 'caisse', 'spent_at' => today()->toDateString()]],
        ])->assertOk()
            ->assertSee('type de charges')->assertSee('montant')
            ->assertSee('name="expenses[2][label]" value="Camion Douala"', false)
            ->assertSee('data-next-index="3"', false);

        $this->assertDatabaseCount('arrivals', 0);
    }

    public function test_an_invalid_product_line_is_shown_again_at_its_place_after_another_was_removed(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->manager()->create())->from(route('admin.arrivals.create'))->followingRedirects()->post(route('admin.arrivals.store'), [
            'account' => 'banque',
            'received_at' => today()->toDateString(),
            'items' => [
                1 => ['product_id' => $product->id, 'lot_number' => 'BON', 'quantity' => 1],
                2 => ['product_id' => $product->id, 'lot_number' => 'FAUX', 'quantity' => 0],
            ],
        ])->assertOk()
            ->assertSee('name="items[1][quantity]" value="1" min="1" class="form-control"', false)
            ->assertSee('name="items[2][quantity]" value="0" min="1" class="form-control is-invalid"', false)
            ->assertSee('data-lines data-next-index="3"', false);
    }

    public function test_updating_an_arrival_does_not_receive_products(): void
    {
        $arrival = Arrival::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->manager()->create())->put(route('admin.arrivals.update', $arrival), [
            'account' => 'banque',
            'received_at' => today()->toDateString(),
            'items' => [['product_id' => $product->id, 'lot_number' => 'X', 'quantity' => 5]],
        ])->assertRedirect(route('admin.arrivals.show', $arrival));

        $this->assertDatabaseCount('stock_batches', 0);
    }

    public function test_an_arrival_cannot_arrive_in_the_future_nor_before_being_ordered(): void
    {
        $this->actingAs(User::factory()->create())->post(route('admin.arrivals.store'), [
            'account' => 'banque',
            'ordered_at' => today()->addDays(3)->toDateString(),
            'received_at' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors(['received_at', 'ordered_at']);

        $this->assertDatabaseCount('arrivals', 0);
    }

    public function test_a_reception_added_to_an_arrival_inherits_its_supplier_and_returns_to_it(): void
    {
        $manager = User::factory()->manager()->create();
        $arrival = Arrival::factory()->create(['supplier_id' => Supplier::factory()->create()->id]);
        $product = Product::factory()->create();

        $this->actingAs($manager)->post(route('admin.stock.entries.store'), [
            'arrival_id' => $arrival->id,
            'product_id' => $product->id,
            'lot_number' => 'LOT-ARR',
            'quantity' => 30,
            'received_at' => today()->toDateString(),
        ])->assertRedirect(route('admin.arrivals.show', $arrival));

        $batch = $product->batches()->sole();
        $this->assertSame($arrival->id, $batch->arrival_id);
        $this->assertSame($arrival->supplier_id, $batch->supplier_id);
        $this->assertSame(30, $product->refresh()->stock_quantity);
    }

    public function test_a_lot_of_an_arrival_keeps_the_arrival_supplier_and_follows_its_change(): void
    {
        $manager = User::factory()->manager()->create();
        $arrival = Arrival::factory()->create(['supplier_id' => Supplier::factory()->create()->id, 'received_at' => today()]);
        $product = Product::factory()->create();

        $this->actingAs($manager)->post(route('admin.stock.entries.store'), [
            'arrival_id' => $arrival->id,
            'supplier_id' => Supplier::factory()->create()->id,
            'product_id' => $product->id,
            'lot_number' => 'LOT-SUP',
            'quantity' => 5,
            'received_at' => today()->toDateString(),
        ]);
        $batch = $product->batches()->sole();
        $this->assertSame($arrival->supplier_id, $batch->supplier_id);

        $newSupplier = Supplier::factory()->create();
        $this->put(route('admin.arrivals.update', $arrival), [
            'account' => 'banque',
            'supplier_id' => $newSupplier->id,
            'received_at' => today()->toDateString(),
        ])->assertRedirect(route('admin.arrivals.show', $arrival));

        $this->assertSame($newSupplier->id, $batch->refresh()->supplier_id);
    }

    public function test_an_arrival_is_archived_when_sold_out_and_reopened_when_the_sale_is_cancelled(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create();
        $arrival = Arrival::factory()->create();
        app(StockService::class)->receive($product, ['arrival_id' => $arrival->id, 'lot_number' => 'L1', 'quantity' => 10], $manager);
        $orderService = app(OrderService::class);
        $order = $orderService->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 10]]);

        $orderService->validate($order, $manager);
        $this->assertTrue($arrival->refresh()->isArchived());

        $orderService->cancel($order->refresh(), $manager);
        $this->assertFalse($arrival->refresh()->isArchived());
    }

    public function test_an_arrival_is_archived_only_once_the_operation_emptying_it_is_committed(): void
    {
        $product = Product::factory()->create();
        $arrival = Arrival::factory()->create();
        $stockService = app(StockService::class);
        $batch = $stockService->receive($product, ['arrival_id' => $arrival->id, 'lot_number' => 'L1', 'quantity' => 10], null);

        DB::transaction(function () use ($stockService, $batch, $arrival): void {
            $stockService->writeOff($batch, 'Lot périmé', null);

            $this->assertFalse($arrival->refresh()->isArchived());
        });

        $this->assertTrue($arrival->refresh()->isArchived());
    }

    public function test_an_inventory_above_the_received_quantity_never_shows_a_negative_progress(): void
    {
        $arrival = Arrival::factory()->create();
        StockBatch::factory()->create(['arrival_id' => $arrival->id, 'quantity_received' => 10, 'quantity' => 12]);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.arrivals.index'))->assertOk()->assertSeeText('0 % vendu')->assertDontSee('-20 %');
    }

    public function test_the_reception_form_offers_the_arrival_it_was_opened_for_even_if_archived_since(): void
    {
        $archived = Arrival::factory()->archived()->create();
        $otherArchived = Arrival::factory()->archived()->create();

        $this->actingAs(User::factory()->manager()->create())->get(route('admin.stock.entries.create', ['arrival' => $archived->id]))
            ->assertOk()
            ->assertSee('<option value="'.$archived->id.'" selected', false)
            ->assertDontSee($otherArchived->label)
            ->assertSee('<a href="'.route('admin.arrivals.show', $archived).'" class="btn btn-outline-secondary">Annuler</a>', false);
    }

    public function test_the_archive_lists_only_sold_out_arrivals(): void
    {
        $archived = Arrival::factory()->archived()->create();
        $open = Arrival::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.arrivals.index', ['vue' => 'archives']))
            ->assertOk()->assertSee($archived->label)->assertDontSee($open->label);

        $this->actingAs($admin)->get(route('admin.arrivals.index'))
            ->assertOk()->assertSee($open->label)->assertDontSee($archived->label);
    }

    public function test_the_arrival_record_gives_quantities_revenue_costs_and_profit(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        $arrival = Arrival::factory()->create();
        app(StockService::class)->receive($product, ['arrival_id' => $arrival->id, 'lot_number' => 'L1', 'quantity' => 10, 'unit_cost' => 400], $manager);
        ArrivalExpense::factory()->for($arrival)->create(['amount' => 500]);
        $orderService = app(OrderService::class);
        $sold = $orderService->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 6]]);
        $orderService->validate($sold, $manager);
        $cancelled = $orderService->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 2]]);
        $orderService->validate($cancelled, $manager);
        $orderService->cancel($cancelled->refresh(), $manager);

        $summary = app(ArrivalService::class)->summary($arrival->refresh());

        $this->assertSame(10, $summary['received']);
        $this->assertSame(6, $summary['sold']);
        $this->assertSame(4, $summary['remaining']);
        $this->assertSame(6000.0, $summary['revenue']);
        $this->assertSame(4000.0, $summary['purchaseCost']);
        $this->assertSame(500.0, $summary['expenses']);
        $this->assertSame(3600.0, $summary['grossMargin']);
        $this->assertSame(1500.0, $summary['profit']);

        $this->actingAs($manager)->get(route('admin.arrivals.show', $arrival))->assertOk()->assertSee($arrival->label);
    }

    public function test_the_treasury_expenses_tied_to_an_arrival_add_to_its_charges(): void
    {
        $arrival = Arrival::factory()->create();
        $transport = ExpenseType::factory()->create(['name' => 'Transport de marchandises', 'category' => CashEntryCategory::Transport]);
        ArrivalExpense::factory()->for($arrival)->create(['label' => 'Manutention au port', 'amount' => 500, 'spent_at' => today()]);
        $entry = CashEntry::factory()->for($arrival)->for($transport)->create(['label' => 'Camion Douala', 'amount' => 1500, 'entry_date' => today()->subDay()]);
        CashEntry::factory()->for(Arrival::factory())->create(['amount' => 7000]);

        $summary = app(ArrivalService::class)->summary($arrival);

        $this->assertSame(2000.0, $summary['expenses']);
        $this->assertSame(2000.0, $summary['totalCost']);
        $this->assertSame(-2000.0, $summary['profit']);

        $editUrl = route('admin.accounting.entries.edit', $entry);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.arrivals.show', $arrival))->assertOk()
            ->assertSeeInOrder(['Charges de l\'arrivage', 'Transport de marchandises', 'Camion Douala', 'Manutention au port', 'Total des charges'])
            ->assertSee($editUrl);
        $this->actingAs(User::factory()->manager()->create())->get(route('admin.arrivals.show', $arrival))->assertOk()
            ->assertSee('Camion Douala')
            ->assertDontSee($editUrl);
    }

    public function test_only_an_arrival_without_lots_can_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $used = Arrival::factory()->create();
        StockBatch::factory()->create(['arrival_id' => $used->id]);
        $empty = Arrival::factory()->create();

        $this->actingAs($admin)->delete(route('admin.arrivals.destroy', $used))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('admin.arrivals.destroy', $empty))->assertRedirect(route('admin.arrivals.index'));

        $this->assertModelExists($used);
        $this->assertModelMissing($empty);
    }

    public function test_an_arrival_with_expenses_or_supplier_payments_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $expense = ArrivalExpense::factory()->create();
        $payment = SupplierPayment::factory()->create(['arrival_id' => Arrival::factory()->create()->id]);
        $entry = CashEntry::factory()->for(Arrival::factory())->create();

        $this->actingAs($admin)->delete(route('admin.arrivals.destroy', $expense->arrival))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('admin.arrivals.destroy', $payment->arrival_id))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('admin.arrivals.destroy', $entry->arrival))->assertSessionHas('error');

        $this->assertModelExists($expense);
        $this->assertModelExists($entry->arrival);
        $this->assertSame($payment->arrival_id, $payment->refresh()->arrival_id);
    }

    public function test_the_supplier_payments_of_an_arrival_follow_its_change_of_supplier(): void
    {
        $arrival = Arrival::factory()->create(['supplier_id' => Supplier::factory()->create()->id, 'received_at' => today()]);
        $payment = SupplierPayment::factory()->create(['supplier_id' => $arrival->supplier_id, 'arrival_id' => $arrival->id]);
        $newSupplier = Supplier::factory()->create();

        $this->actingAs(User::factory()->manager()->create())->put(route('admin.arrivals.update', $arrival), [
            'account' => 'banque',
            'supplier_id' => $newSupplier->id,
            'received_at' => today()->toDateString(),
        ])->assertRedirect(route('admin.arrivals.show', $arrival));

        $this->assertSame($newSupplier->id, $payment->refresh()->supplier_id);
    }

    public function test_the_supplier_of_a_paid_arrival_cannot_be_removed(): void
    {
        $supplier = Supplier::factory()->create();
        $arrival = Arrival::factory()->create(['supplier_id' => $supplier->id, 'received_at' => today()]);
        SupplierPayment::factory()->create(['supplier_id' => $supplier->id, 'arrival_id' => $arrival->id]);

        $this->actingAs(User::factory()->manager()->create())->put(route('admin.arrivals.update', $arrival), [
            'account' => 'banque',
            'supplier_id' => '',
            'received_at' => today()->toDateString(),
        ])->assertSessionHas('error');

        $this->assertSame($supplier->id, $arrival->refresh()->supplier_id);
    }

    public function test_the_lots_of_an_arrival_leave_its_supplier_account_when_the_supplier_is_removed(): void
    {
        $supplier = Supplier::factory()->create();
        $arrival = Arrival::factory()->create(['supplier_id' => $supplier->id, 'received_at' => today()]);
        $batch = StockBatch::factory()->create(['arrival_id' => $arrival->id, 'supplier_id' => $supplier->id, 'unit_cost' => null]);

        $this->actingAs(User::factory()->manager()->create())->put(route('admin.arrivals.update', $arrival), [
            'account' => 'banque',
            'supplier_id' => '',
            'received_at' => today()->toDateString(),
        ])->assertSessionHas('success');

        $this->assertNull($arrival->refresh()->supplier_id);
        $this->assertNull($batch->refresh()->supplier_id);
    }

    public function test_correcting_the_arrival_date_moves_the_lots_received_that_day_only(): void
    {
        $this->travelTo('2027-03-10');
        $arrival = Arrival::factory()->create(['year' => 2027, 'number' => 1, 'ordered_at' => null, 'received_at' => '2027-03-05']);
        $sameDay = StockBatch::factory()->create(['arrival_id' => $arrival->id, 'received_at' => '2027-03-05', 'unit_cost' => null]);
        $later = StockBatch::factory()->create(['arrival_id' => $arrival->id, 'received_at' => '2027-03-08', 'unit_cost' => null]);
        $elsewhere = StockBatch::factory()->create(['received_at' => '2027-03-05']);

        $this->actingAs(User::factory()->manager()->create())->put(route('admin.arrivals.update', $arrival), [
            'account' => 'banque',
            'received_at' => '2027-03-02',
        ])->assertSessionHas('success');

        $this->assertSame('2027-03-02', $sameDay->refresh()->received_at->toDateString());
        $this->assertSame('2027-03-08', $later->refresh()->received_at->toDateString());
        $this->assertSame('2027-03-05', $elsewhere->refresh()->received_at->toDateString());
    }

    public function test_an_arrival_moved_to_another_year_takes_the_next_number_of_that_year(): void
    {
        $this->travelTo('2027-03-10');
        Arrival::factory()->create(['year' => 2026, 'number' => 4]);
        $arrival = Arrival::factory()->create(['year' => 2027, 'number' => 1, 'ordered_at' => null, 'received_at' => '2027-01-05']);

        $this->actingAs(User::factory()->manager()->create())->put(route('admin.arrivals.update', $arrival), [
            'account' => 'banque',
            'received_at' => '2026-12-28',
        ])->assertSessionHas('success');

        $this->assertSame('Commande 5 – 2026', $arrival->refresh()->label);
    }

    public function test_staff_record_and_remove_expenses_of_an_arrival(): void
    {
        $manager = User::factory()->manager()->create();
        $arrival = Arrival::factory()->create();
        $customs = ExpenseType::factory()->create(['name' => 'Impôts & taxes', 'category' => CashEntryCategory::Taxes]);
        CashEntry::factory()->income(CashEntryCategory::OpeningBalance)->create(['account' => TreasuryAccount::Bank, 'amount' => 500000, 'entry_date' => today()->subMonth()]);

        $this->actingAs($manager)->post(route('admin.arrivals.expenses.store', $arrival), ['expense_type_id' => '', 'amount' => 0, 'spent_at' => today()->toDateString()])
            ->assertSessionHasErrors(['expense_type_id', 'amount']);

        $this->actingAs($manager)->post(route('admin.arrivals.expenses.store', $arrival), ['expense_type_id' => $customs->id, 'label' => 'Dédouanement', 'amount' => 180000, 'account' => 'banque', 'spent_at' => today()->toDateString()])
            ->assertSessionHas('success');
        $expense = $arrival->expenses()->sole();
        $this->assertTrue($expense->expenseType->is($customs));
        $this->assertSame('Dédouanement', $expense->label);
        $this->assertSame('180000.00', $expense->amount);
        $this->assertSame(TreasuryAccount::Bank, $expense->account);
        $this->actingAs($manager)->get(route('admin.arrivals.show', $arrival))->assertOk()
            ->assertSeeInOrder(['Charges de l\'arrivage', 'Impôts & taxes', 'Dédouanement', 'Total des charges']);

        $this->actingAs($manager)->delete(route('admin.arrivals.expenses.destroy', [$arrival, $expense]))->assertSessionHas('success');
        $this->assertModelMissing($expense);
    }

    public function test_an_arrival_charge_without_detail_is_labelled_with_its_type(): void
    {
        $arrival = Arrival::factory()->create();
        $transport = ExpenseType::factory()->create(['name' => 'Transport de marchandises', 'category' => CashEntryCategory::Transport]);
        CashEntry::factory()->income(CashEntryCategory::OpeningBalance)->create(['account' => TreasuryAccount::Cash, 'amount' => 50000, 'entry_date' => today()->subMonth()]);

        $this->actingAs(User::factory()->manager()->create())->post(route('admin.arrivals.expenses.store', $arrival), [
            'expense_type_id' => $transport->id, 'label' => '', 'amount' => 25000, 'account' => 'caisse', 'spent_at' => today()->toDateString(),
        ])->assertSessionHas('success');

        $this->assertSame('Transport de marchandises', $arrival->expenses()->sole()->label);
    }

    public function test_only_active_types_counting_in_the_profit_can_be_charged_to_an_arrival(): void
    {
        $manager = User::factory()->manager()->create();
        $arrival = Arrival::factory()->create();
        ExpenseType::factory()->create(['name' => 'Transport de marchandises', 'category' => CashEntryCategory::Transport]);
        $disabledType = ExpenseType::factory()->inactive()->create(['name' => 'Ancien transitaire']);
        $withdrawal = ExpenseType::factory()->create(['name' => 'Dotation parent', 'category' => CashEntryCategory::OwnerWithdrawal]);

        $this->actingAs($manager)->get(route('admin.arrivals.show', $arrival))->assertOk()
            ->assertSee('Transport de marchandises')->assertDontSee('Ancien transitaire')->assertDontSee('Dotation parent');

        foreach ([$disabledType, $withdrawal] as $refusedType) {
            $this->actingAs($manager)->post(route('admin.arrivals.expenses.store', $arrival), [
                'expense_type_id' => $refusedType->id, 'amount' => 1000, 'account' => 'caisse', 'spent_at' => today()->toDateString(),
            ])->assertSessionHasErrors('expense_type_id');
        }
        $this->assertDatabaseCount('arrival_expenses', 0);
    }

    public function test_an_expense_recorded_before_types_existed_still_shows_its_label(): void
    {
        $expense = ArrivalExpense::factory()->create(['expense_type_id' => null, 'label' => 'Manutention au port']);

        $this->actingAs(User::factory()->manager()->create())->get(route('admin.arrivals.show', $expense->arrival))
            ->assertOk()->assertSee('Manutention au port');
    }

    public function test_an_expense_cannot_be_removed_through_another_arrival(): void
    {
        $expense = ArrivalExpense::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('admin.arrivals.expenses.destroy', [Arrival::factory()->create(), $expense]))
            ->assertNotFound();

        $this->assertModelExists($expense);
    }
}
