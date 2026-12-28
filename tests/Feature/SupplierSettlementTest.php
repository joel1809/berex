<?php

namespace Tests\Feature;

use App\Enums\CashEntryCategory;
use App\Enums\TreasuryAccount;
use App\Models\Arrival;
use App\Models\CashEntry;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Services\TreasuryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * There is no credit with suppliers: an arrival is paid as soon as it is recorded.
 */
class SupplierSettlementTest extends TestCase
{
    use RefreshDatabase;

    private function deposit(TreasuryAccount $account, float $amount): void
    {
        CashEntry::factory()->income(CashEntryCategory::OpeningBalance)->create(['account' => $account, 'amount' => $amount, 'entry_date' => today()->subMonths(2)]);
    }

    /**
     * An arrival of 100 units at 500, as recorded before payments were automatic: nothing was paid.
     */
    private function unpaidArrival(): Arrival
    {
        $supplier = Supplier::factory()->create();
        $arrival = Arrival::factory()->create(['supplier_id' => $supplier->id]);
        StockBatch::factory()->create(['arrival_id' => $arrival->id, 'supplier_id' => $supplier->id, 'quantity_received' => 100, 'quantity' => 100, 'unit_cost' => 500]);

        return $arrival;
    }

    public function test_recording_an_arrival_pays_its_supplier_from_the_chosen_account(): void
    {
        $manager = User::factory()->manager()->create();
        $supplier = Supplier::factory()->create();
        $receivedAt = today()->subDays(3)->toDateString();
        $this->deposit(TreasuryAccount::Cash, 60000);

        $this->actingAs($manager)->post(route('admin.arrivals.store'), [
            'supplier_id' => $supplier->id, 'account' => 'caisse', 'received_at' => $receivedAt,
            'items' => [['product_id' => Product::factory()->create()->id, 'lot_number' => 'L-1', 'quantity' => 100, 'unit_cost' => 500]],
        ])->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'Achat payé : 50 000 FCFA (Caisse).'));

        $payment = Arrival::query()->sole()->supplierPayments()->sole();
        $this->assertSame('50000.00', $payment->amount);
        $this->assertSame(TreasuryAccount::Cash, $payment->account);
        $this->assertSame($receivedAt, $payment->paid_at->toDateString());
        $this->assertSame($supplier->id, $payment->supplier_id);
        $this->assertSame($manager->id, $payment->recorded_by);
        $this->assertSame(10000.0, app(TreasuryService::class)->balances()['caisse']);
    }

    public function test_an_arrival_the_account_cannot_pay_is_not_recorded(): void
    {
        $this->deposit(TreasuryAccount::Bank, 49999);

        $this->actingAs(User::factory()->manager()->create())->post(route('admin.arrivals.store'), [
            'account' => 'banque', 'received_at' => today()->toDateString(),
            'items' => [['product_id' => Product::factory()->create()->id, 'lot_number' => 'L-1', 'quantity' => 100, 'unit_cost' => 500]],
        ])->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Solde insuffisant'));

        $this->assertDatabaseCount('arrivals', 0);
        $this->assertDatabaseCount('stock_batches', 0);
        $this->assertDatabaseCount('supplier_payments', 0);
    }

    public function test_the_account_paying_the_arrival_is_required(): void
    {
        $this->actingAs(User::factory()->manager()->create())->post(route('admin.arrivals.store'), ['received_at' => today()->toDateString()])
            ->assertSessionHasErrors('account');
    }

    public function test_the_payment_follows_added_products_and_cost_corrections(): void
    {
        $manager = User::factory()->manager()->create();
        $arrival = Arrival::factory()->create();
        $product = Product::factory()->create();
        $this->deposit(TreasuryAccount::Bank, 100000);

        $this->actingAs($manager)->post(route('admin.stock.entries.store'), [
            'arrival_id' => $arrival->id, 'product_id' => $product->id, 'lot_number' => 'L-1', 'quantity' => 100, 'unit_cost' => 500, 'received_at' => today()->toDateString(),
        ])->assertSessionHas('success');
        $payment = $arrival->supplierPayments()->sole();
        $this->assertSame('50000.00', $payment->amount);
        $this->assertNull($payment->supplier_id);

        $batch = $product->batches()->sole();
        $this->actingAs($manager)->put(route('admin.stock.batches.cost', $batch), ['unit_cost' => 700])->assertSessionHas('success');
        $this->assertSame('70000.00', $arrival->supplierPayments()->sole()->amount);

        $this->actingAs($manager)->put(route('admin.stock.batches.cost', $batch), ['unit_cost' => 1001])->assertSessionHas('error');
        $this->assertSame('700.00', $batch->refresh()->unit_cost);
        $this->assertSame('70000.00', $arrival->supplierPayments()->sole()->amount);

        $this->actingAs($manager)->put(route('admin.stock.batches.cost', $batch), ['unit_cost' => ''])->assertSessionHas('success');
        $this->assertSame(0, $arrival->supplierPayments()->count());
    }

    public function test_changing_the_account_or_the_arrival_date_moves_the_payment(): void
    {
        $admin = User::factory()->admin()->create();
        $arrival = $this->unpaidArrival();
        $this->deposit(TreasuryAccount::Bank, 50000);
        $this->deposit(TreasuryAccount::Cash, 50000);
        $details = ['supplier_id' => $arrival->supplier_id, 'account' => 'banque', 'received_at' => $arrival->received_at->toDateString()];
        $this->actingAs($admin)->put(route('admin.arrivals.update', $arrival), $details)->assertSessionHas('success');

        $this->actingAs($admin)->put(route('admin.arrivals.update', $arrival), [...$details, 'account' => 'caisse', 'received_at' => today()->toDateString()])
            ->assertSessionHas('success');

        $payment = $arrival->supplierPayments()->sole();
        $this->assertSame(TreasuryAccount::Cash, $payment->account);
        $this->assertSame(today()->toDateString(), $payment->paid_at->toDateString());
        $this->assertSame(['caisse' => 0.0, 'banque' => 50000.0, 'mobile_money' => 0.0], app(TreasuryService::class)->balances());
    }

    public function test_an_arrival_unpaid_before_the_change_is_listed_then_settled_for_the_rest_when_saved(): void
    {
        $admin = User::factory()->admin()->create();
        $arrival = $this->unpaidArrival();
        SupplierPayment::factory()->create(['supplier_id' => $arrival->supplier_id, 'arrival_id' => $arrival->id, 'amount' => 30000]);
        $this->deposit(TreasuryAccount::Bank, 100000);
        $this->actingAs($admin)->get(route('admin.accounting.suppliers'))->assertOk()->assertSee('non réglés')->assertSee('20 000 FCFA');

        $this->actingAs($admin)->put(route('admin.arrivals.update', $arrival), [
            'supplier_id' => $arrival->supplier_id, 'account' => 'banque', 'received_at' => $arrival->received_at->toDateString(),
        ])->assertSessionHas('success');

        $this->assertSame('20000.00', $arrival->supplierPayments()->where('is_automatic', true)->sole()->amount);
        $this->actingAs($admin)->get(route('admin.accounting.suppliers'))->assertOk()->assertDontSee('non réglés')->assertSee('50 000 FCFA');
    }

    public function test_only_payments_entered_by_hand_can_be_deleted_and_the_arrival_stays_paid(): void
    {
        $admin = User::factory()->admin()->create();
        $arrival = $this->unpaidArrival();
        $manualPayment = SupplierPayment::factory()->create(['supplier_id' => $arrival->supplier_id, 'arrival_id' => $arrival->id, 'amount' => 50000]);
        $this->deposit(TreasuryAccount::Bank, 100000);

        $this->actingAs($admin)->delete(route('admin.accounting.supplier-payments.destroy', $manualPayment))->assertSessionHas('success');
        $payment = $arrival->supplierPayments()->sole();
        $this->assertTrue($payment->is_automatic);
        $this->assertSame('50000.00', $payment->amount);

        $this->actingAs($admin)->delete(route('admin.accounting.supplier-payments.destroy', $payment))->assertSessionHas('error');
        $this->assertModelExists($payment);
    }

    public function test_a_lot_outside_any_arrival_moves_no_money(): void
    {
        $this->actingAs(User::factory()->manager()->create())->post(route('admin.stock.entries.store'), [
            'product_id' => Product::factory()->create()->id, 'lot_number' => 'STOCK-0', 'quantity' => 10, 'unit_cost' => 500, 'received_at' => today()->toDateString(),
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('supplier_payments', 0);
    }

    public function test_a_purchase_exceeding_what_can_be_stored_is_refused(): void
    {
        $this->actingAs(User::factory()->manager()->create())->post(route('admin.arrivals.store'), [
            'account' => 'banque', 'received_at' => today()->toDateString(),
            'items' => [['product_id' => Product::factory()->create()->id, 'lot_number' => 'L1', 'quantity' => 1000, 'unit_cost' => 9999999999]],
        ])->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'dépasse le maximum'));

        $this->assertDatabaseCount('arrivals', 0);
    }

    public function test_the_payment_is_rounded_to_the_currency(): void
    {
        $admin = User::factory()->admin()->create();
        $this->deposit(TreasuryAccount::Bank, 1000);

        $this->actingAs($admin)->post(route('admin.arrivals.store'), [
            'account' => 'banque', 'received_at' => today()->toDateString(),
            'items' => [['product_id' => Product::factory()->create()->id, 'lot_number' => 'L-1', 'quantity' => 3, 'unit_cost' => 33.45]],
        ])->assertSessionHas('success');

        $arrival = Arrival::query()->sole();
        $this->assertSame('100.00', $arrival->supplierPayments()->sole()->amount);
        $this->actingAs($admin)->get(route('admin.arrivals.show', $arrival))->assertOk()->assertSee('Payé automatiquement')->assertDontSee('Reste à payer');
        $this->actingAs($admin)->get(route('admin.accounting.suppliers'))->assertOk()->assertSee('Non précisé')->assertDontSee('non réglés');
        $this->actingAs($admin)->get(route('admin.accounting.treasury'))->assertOk()->assertSee('Fournisseur non précisé');
    }
}
