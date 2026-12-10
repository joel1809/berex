<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Arrival;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\User;
use App\Services\OrderService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Correcting and removing sales entered by mistake.
 */
class OrderCorrectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_order_page_offers_cancel_edit_and_delete_for_an_unpaid_order(): void
    {
        $order = app(OrderService::class)->create(Customer::factory()->create(), null, null, [['product_id' => Product::factory()->create()->id, 'quantity' => 1]]);

        $this->actingAs(User::factory()->create())->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee(route('admin.orders.cancel', $order))
            ->assertSee(route('admin.orders.edit', $order))
            ->assertSee(route('admin.orders.destroy', $order));
    }

    public function test_a_pending_order_quantity_is_corrected_with_its_agreed_price(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        $customer = Customer::factory()->create();
        $order = app(OrderService::class)->create($customer, null, $manager, [['product_id' => $product->id, 'quantity' => 200]]);
        $product->update(['unit_price' => 5000]);

        $this->actingAs($manager)->put(route('admin.orders.update', $order), [
            'customer_id' => $customer->id,
            'ordered_at' => today()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 100]],
        ])->assertRedirect(route('admin.orders.show', $order));

        $item = $order->items()->sole();
        $this->assertSame(100, $item->quantity);
        $this->assertSame('1000.00', $item->unit_price);
        $this->assertSame('100000.00', $order->refresh()->total_amount);
    }

    public function test_correcting_a_validated_order_puts_the_difference_back_in_stock(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create();
        StockBatch::factory()->for($product)->create(['quantity' => 300, 'quantity_received' => 300]);
        $customer = Customer::factory()->create();
        $orderService = app(OrderService::class);
        $order = $orderService->create($customer, null, $manager, [['product_id' => $product->id, 'quantity' => 200]]);
        $orderService->validate($order, $manager);

        $this->actingAs($manager)->put(route('admin.orders.update', $order), [
            'customer_id' => $customer->id,
            'ordered_at' => today()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 100]],
        ])->assertSessionHas('success');

        $this->assertSame(200, $product->refresh()->stock_quantity);
        $this->assertSame(OrderStatus::Validated, $order->refresh()->status);

        $orderService->cancel($order, $manager);
        $this->assertSame(300, $product->refresh()->stock_quantity);
    }

    public function test_a_correction_needing_more_stock_than_available_changes_nothing(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create();
        StockBatch::factory()->for($product)->create(['quantity' => 10, 'quantity_received' => 10]);
        $customer = Customer::factory()->create();
        $orderService = app(OrderService::class);
        $order = $orderService->create($customer, null, $manager, [['product_id' => $product->id, 'quantity' => 5]]);
        $orderService->validate($order, $manager);

        $this->actingAs($manager)->put(route('admin.orders.update', $order), [
            'customer_id' => $customer->id,
            'ordered_at' => today()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 50]],
        ])->assertSessionHas('error');

        $this->assertSame(5, $order->items()->sole()->quantity);
        $this->assertSame(5, $product->refresh()->stock_quantity);
    }

    public function test_deleting_a_validated_order_returns_its_goods_to_stock(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create();
        StockBatch::factory()->for($product)->create(['quantity' => 50, 'quantity_received' => 50]);
        $orderService = app(OrderService::class);
        $order = $orderService->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 20]]);
        $orderService->validate($order, $manager);

        $this->actingAs($manager)->delete(route('admin.orders.destroy', $order))->assertRedirect(route('admin.orders.index'));

        $this->assertModelMissing($order);
        $this->assertSame(50, $product->refresh()->stock_quantity);
    }

    public function test_a_paid_order_can_be_corrected_but_not_deleted(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        StockBatch::factory()->for($product)->create(['quantity' => 50, 'quantity_received' => 50]);
        $customer = Customer::factory()->create();
        $orderService = app(OrderService::class);
        $order = $orderService->create($customer, null, $manager, [['product_id' => $product->id, 'quantity' => 2]]);
        $orderService->validate($order, $manager);
        Payment::factory()->for($order)->create(['amount' => 2000]);

        $this->actingAs($manager)->get(route('admin.orders.show', $order))
            ->assertSee(route('admin.orders.edit', $order))
            ->assertDontSee('data-confirm-label="Supprimer"', false);
        $this->actingAs($manager)->get(route('admin.orders.edit', $order))->assertOk()->assertSee('Déjà encaissé');

        $this->actingAs($manager)->put(route('admin.orders.update', $order), [
            'customer_id' => $customer->id,
            'ordered_at' => today()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
        ])->assertSessionHas('success');

        $this->assertSame(5, $order->items()->sole()->quantity);
        $this->assertSame('5000.00', $order->refresh()->total_amount);
        $this->assertSame(3000.0, $order->balanceDue());
        $this->assertSame(45, $product->refresh()->stock_quantity);

        $this->actingAs($manager)->delete(route('admin.orders.destroy', $order))->assertSessionHas('error');
        $this->assertModelExists($order);
    }

    public function test_a_paid_order_cannot_be_corrected_below_the_amount_collected(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        StockBatch::factory()->for($product)->create(['quantity' => 50, 'quantity_received' => 50]);
        $customer = Customer::factory()->create();
        $orderService = app(OrderService::class);
        $order = $orderService->create($customer, null, $manager, [['product_id' => $product->id, 'quantity' => 5]]);
        $orderService->validate($order, $manager);
        Payment::factory()->for($order)->create(['amount' => 5000]);

        $this->actingAs($manager)->put(route('admin.orders.update', $order), [
            'customer_id' => $customer->id,
            'ordered_at' => today()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 4]],
        ])->assertSessionHas('error');

        $this->assertSame(5, $order->items()->sole()->quantity);
        $this->assertSame('5000.00', $order->refresh()->total_amount);
        $this->assertSame(45, $product->refresh()->stock_quantity);
    }

    public function test_a_cancelled_order_cannot_be_corrected(): void
    {
        $manager = User::factory()->manager()->create();
        $order = app(OrderService::class)->create(Customer::factory()->create(), null, $manager, [['product_id' => Product::factory()->create()->id, 'quantity' => 1]]);
        app(OrderService::class)->cancel($order, $manager);

        $this->actingAs($manager)->get(route('admin.orders.edit', $order))->assertRedirect(route('admin.orders.show', $order));
    }

    public function test_a_sale_is_recorded_on_the_chosen_day_but_never_in_the_future(): void
    {
        $manager = User::factory()->manager()->create();
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($manager)->post(route('admin.orders.store'), [
            'customer_id' => $customer->id,
            'ordered_at' => today()->addDay()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('ordered_at');

        $this->actingAs($manager)->post(route('admin.orders.store'), [
            'customer_id' => $customer->id,
            'ordered_at' => today()->subDays(2)->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $this->assertSame(today()->subDays(2)->toDateString(), Order::sole()->ordered_at->toDateString());
    }

    public function test_a_sale_is_taken_from_the_older_arrival_first_and_shows_where_it_came_from(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create();
        $first = Arrival::factory()->create(['number' => 1]);
        $second = Arrival::factory()->create(['number' => 2]);
        $stockService = app(StockService::class);
        $stockService->receive($product, ['arrival_id' => $second->id, 'lot_number' => 'NEW', 'quantity' => 50, 'received_at' => today()->toDateString()], $manager);
        $stockService->receive($product, ['arrival_id' => $first->id, 'lot_number' => 'OLD', 'quantity' => 3, 'received_at' => today()->subMonth()->toDateString()], $manager);
        $orderService = app(OrderService::class);
        $order = $orderService->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 20]]);

        $orderService->validate($order, $manager);

        $this->assertTrue($first->refresh()->isArchived());
        $this->assertSame(33, StockBatch::where('lot_number', 'NEW')->sole()->quantity);
        $this->actingAs($manager)->get(route('admin.orders.show', $order))
            ->assertSee($first->label.' (lot OLD) ×3')
            ->assertSee($second->label.' (lot NEW) ×17');
    }
}
