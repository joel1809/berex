<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_enter_a_clinic_order_for_one_of_its_requesters_with_frozen_prices(): void
    {
        $manager = User::factory()->manager()->create();
        $contact = CustomerContact::factory()->create();
        $product = Product::factory()->create(['unit_price' => 2500]);

        $response = $this->actingAs($manager)->post(route('admin.orders.store'), [
            'customer_id' => $contact->customer_id,
            'contact_id' => $contact->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $order = Order::sole();
        $response->assertRedirect(route('admin.orders.show', $order));
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame($contact->id, $order->contact_id);
        $this->assertSame($manager->id, $order->created_by);
        $this->assertSame('12500.00', $order->total_amount);
        $this->assertSame(5, $order->items()->sole()->quantity);

        $product->update(['unit_price' => 9999]);
        $this->assertSame('2500.00', $order->items()->sole()->unit_price);
    }

    public function test_the_requester_must_belong_to_the_chosen_customer(): void
    {
        $contactOfAnotherClinic = CustomerContact::factory()->create();

        $this->actingAs(User::factory()->create())->post(route('admin.orders.store'), [
            'customer_id' => Customer::factory()->clinic()->create()->id,
            'contact_id' => $contactOfAnotherClinic->id,
            'items' => [['product_id' => Product::factory()->create()->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('contact_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_an_inactive_customer_cannot_order(): void
    {
        $this->actingAs(User::factory()->create())->post(route('admin.orders.store'), [
            'customer_id' => Customer::factory()->inactive()->create()->id,
            'items' => [['product_id' => Product::factory()->create()->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('customer_id');
    }

    public function test_validation_takes_stock_from_earliest_expiring_lots_and_skips_expired_ones(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create();
        $expired = StockBatch::factory()->expired()->for($product)->create(['quantity' => 50, 'quantity_received' => 50]);
        $late = StockBatch::factory()->for($product)->create(['quantity' => 10, 'quantity_received' => 10, 'expires_at' => today()->addYear()]);
        $soon = StockBatch::factory()->for($product)->create(['quantity' => 4, 'quantity_received' => 4, 'expires_at' => today()->addMonth()]);
        $order = app(OrderService::class)->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 6]]);

        $this->actingAs($manager)->post(route('admin.orders.validate', $order))->assertSessionHas('success');

        $this->assertSame(OrderStatus::Validated, $order->refresh()->status);
        $this->assertSame(0, $soon->refresh()->quantity);
        $this->assertSame(8, $late->refresh()->quantity);
        $this->assertSame(50, $expired->refresh()->quantity);
        $this->assertSame(58, $product->refresh()->stock_quantity);
        $this->assertSame(-6, (int) $order->stockMovements()->where('type', StockMovementType::OrderExit)->sum('quantity'));
    }

    public function test_validation_is_refused_when_sellable_stock_is_insufficient(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create();
        StockBatch::factory()->for($product)->create(['quantity' => 2, 'quantity_received' => 2]);
        StockBatch::factory()->expired()->for($product)->create(['quantity' => 100, 'quantity_received' => 100]);
        $order = app(OrderService::class)->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 5]]);

        $this->actingAs($manager)->post(route('admin.orders.validate', $order))->assertSessionHas('error');

        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cancelling_a_validated_order_puts_stock_back_into_its_lots(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create();
        $batch = StockBatch::factory()->for($product)->create(['quantity' => 10, 'quantity_received' => 10]);
        $service = app(OrderService::class);
        $order = $service->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 7]]);
        $service->validate($order, $manager);

        $this->actingAs($manager)->post(route('admin.orders.cancel', $order))->assertSessionHas('success');

        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        $this->assertSame(10, $batch->refresh()->quantity);
        $this->assertSame(10, $product->refresh()->stock_quantity);
    }

    public function test_a_delivered_order_can_no_longer_be_cancelled(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create();
        StockBatch::factory()->for($product)->create(['quantity' => 10, 'quantity_received' => 10]);
        $service = app(OrderService::class);
        $order = $service->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 1]]);
        $service->validate($order, $manager);
        $service->deliver($order->refresh());

        $this->actingAs($manager)->post(route('admin.orders.cancel', $order))->assertSessionHas('error');

        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
    }

    public function test_an_order_with_a_payment_cannot_be_cancelled(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        StockBatch::factory()->for($product)->create(['quantity' => 10, 'quantity_received' => 10]);
        $service = app(OrderService::class);
        $order = $service->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 2]]);
        $service->validate($order, $manager);
        $service->recordPayment($order->refresh(), ['amount' => 500, 'method' => 'especes', 'paid_at' => today()->toDateString()], $manager);

        $this->actingAs($manager)->get(route('admin.orders.show', $order))->assertOk()->assertDontSee(route('admin.orders.cancel', $order));
        $this->actingAs($manager)->post(route('admin.orders.cancel', $order))->assertSessionHas('error');

        $this->assertSame(OrderStatus::Validated, $order->refresh()->status);
        $this->assertSame(8, $product->refresh()->stock_quantity);
    }

    public function test_payment_cannot_exceed_the_balance_due(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        $order = app(OrderService::class)->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 2]]);
        $payment = ['method' => 'especes', 'paid_at' => today()->toDateString()];

        $this->actingAs($manager)->post(route('admin.orders.payments.store', $order), [...$payment, 'amount' => 1500])->assertSessionHas('success');
        $this->actingAs($manager)->post(route('admin.orders.payments.store', $order), [...$payment, 'amount' => 600])->assertSessionHas('error');

        $this->assertSame(500.0, $order->refresh()->balanceDue());
        $this->assertSame('Partielle', $order->paymentLabel());
    }
}
