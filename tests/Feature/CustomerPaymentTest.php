<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\TreasuryAccount;
use App\Models\CashEntry;
use App\Models\Customer;
use App\Models\ExpenseType;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Customer payments: amounts the currency can actually hold, and removal of a payment entered by mistake.
 */
class CustomerPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function orderWithPayment(float $paid = 1500): Order
    {
        $product = Product::factory()->create(['unit_price' => 1000]);
        $order = app(OrderService::class)->create(Customer::factory()->create(), null, $this->admin, [['product_id' => $product->id, 'quantity' => 2]]);
        app(OrderService::class)->recordPayment($order, ['amount' => $paid, 'method' => 'especes', 'paid_at' => today()->toDateString()], $this->admin);

        return $order->refresh();
    }

    public function test_an_administrator_removes_a_payment_entered_by_mistake(): void
    {
        $order = $this->orderWithPayment();
        $payment = $order->payments()->sole();

        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))->assertOk()
            ->assertSee(route('admin.orders.payments.destroy', [$order, $payment]));
        $this->actingAs($this->admin)->delete(route('admin.orders.payments.destroy', [$order, $payment]))->assertSessionHas('success');

        $this->assertModelMissing($payment);
        $this->assertSame(2000.0, $order->refresh()->balanceDue());
        $this->actingAs($this->admin)->post(route('admin.orders.cancel', $order))->assertSessionHas('success');
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
    }

    public function test_a_manager_cannot_remove_a_payment(): void
    {
        $manager = User::factory()->manager()->create();
        $order = $this->orderWithPayment();
        $payment = $order->payments()->sole();

        $this->actingAs($manager)->get(route('admin.orders.show', $order))->assertOk()
            ->assertDontSee(route('admin.orders.payments.destroy', [$order, $payment]));
        $this->actingAs($manager)->delete(route('admin.orders.payments.destroy', [$order, $payment]))->assertForbidden();

        $this->assertModelExists($payment);
    }

    public function test_a_payment_is_only_removed_through_its_own_order(): void
    {
        $payment = $this->orderWithPayment()->payments()->sole();
        $otherOrder = $this->orderWithPayment();

        $this->actingAs($this->admin)->delete(route('admin.orders.payments.destroy', [$otherOrder, $payment]))->assertNotFound();

        $this->assertModelExists($payment);
    }

    public function test_a_payment_whose_money_was_spent_cannot_be_removed(): void
    {
        $order = $this->orderWithPayment();
        CashEntry::factory()->create([
            'expense_type_id' => ExpenseType::factory()->create()->id, 'account' => TreasuryAccount::Cash, 'amount' => 1000, 'entry_date' => today(),
        ]);

        $this->actingAs($this->admin)->delete(route('admin.orders.payments.destroy', [$order, $order->payments()->sole()]))
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Solde insuffisant'));

        $this->assertSame(1, Payment::query()->count());
    }

    public function test_amounts_cannot_have_centimes_in_a_currency_without_them(): void
    {
        $order = $this->orderWithPayment(1000);
        $payment = ['method' => 'especes', 'paid_at' => today()->toDateString()];

        $this->actingAs($this->admin)->post(route('admin.orders.payments.store', $order), [...$payment, 'amount' => 0.5])
            ->assertSessionHasErrors(['amount' => 'Le champ montant doit être un montant sans centimes.']);
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'reference' => 'GANT-01', 'name' => 'Gants', 'unit' => 'boîte', 'unit_price' => 1250.5, 'alert_threshold' => 10,
        ])->assertSessionHasErrors('unit_price');
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'reference' => 'GANT-02', 'name' => 'Gants', 'unit' => 'boîte', 'unit_price' => '1250.00', 'alert_threshold' => 10,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post(route('admin.orders.payments.store', $order), [...$payment, 'amount' => 1000])->assertSessionHas('success');
        $this->assertSame('Payée', $order->refresh()->paymentLabel());
    }

    public function test_a_currency_with_centimes_accepts_them_down_to_its_smallest_unit(): void
    {
        config(['berex.currency_decimals' => 2]);
        $product = Product::factory()->create(['unit_price' => 1250.5]);
        $order = app(OrderService::class)->create(Customer::factory()->create(), null, $this->admin, [['product_id' => $product->id, 'quantity' => 1]]);
        $payment = ['method' => 'especes', 'paid_at' => today()->toDateString()];

        $this->actingAs($this->admin)->post(route('admin.orders.payments.store', $order), [...$payment, 'amount' => 1250])->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.orders.payments.store', $order), [...$payment, 'amount' => 0.005])->assertSessionHasErrors('amount');
        $this->actingAs($this->admin)->post(route('admin.orders.payments.store', $order), [...$payment, 'amount' => 0.5])->assertSessionHas('success');

        $this->assertSame('Payée', $order->refresh()->paymentLabel());
    }
}
