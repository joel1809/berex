<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Arrival;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Choosing, on each order line, the supplier arrival that serves the customer.
 */
class OrderArrivalTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Product $product;

    private Arrival $olderArrival;

    private Arrival $newerArrival;

    private StockBatch $olderBatch;

    private StockBatch $newerBatch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::factory()->manager()->create();
        $this->product = Product::factory()->create();
        $this->olderArrival = Arrival::factory()->create(['number' => 1]);
        $this->newerArrival = Arrival::factory()->create(['number' => 2]);
        $this->olderBatch = StockBatch::factory()->for($this->product)->for($this->olderArrival)->create(['quantity' => 10, 'quantity_received' => 10, 'expires_at' => today()->addMonth()]);
        $this->newerBatch = StockBatch::factory()->for($this->product)->for($this->newerArrival)->create(['quantity' => 30, 'quantity_received' => 30, 'expires_at' => today()->addYear()]);
    }

    public function test_the_order_form_offers_the_arrivals_holding_stock(): void
    {
        $this->actingAs($this->manager)->get(route('admin.orders.create'))
            ->assertOk()
            ->assertSee('Automatique (péremption la plus proche)')
            ->assertSee($this->olderArrival->label)
            ->assertSee($this->newerArrival->label);
    }

    public function test_the_order_form_shows_only_stock_that_can_still_be_sold(): void
    {
        StockBatch::factory()->for($this->product)->create(['quantity' => 5, 'quantity_received' => 5, 'expires_at' => today()->subDay()]);

        $this->actingAs($this->manager)->get(route('admin.orders.create'))
            ->assertOk()
            ->assertSee('data-stock="40"', false);
    }

    public function test_correcting_a_validated_order_counts_the_goods_it_already_took_as_available(): void
    {
        $orderService = app(OrderService::class);
        $order = $orderService->create(Customer::factory()->create(), null, $this->manager, [['product_id' => $this->product->id, 'quantity' => 6]]);
        $orderService->validate($order, $this->manager);

        $this->actingAs($this->manager)->get(route('admin.orders.edit', $order))
            ->assertOk()
            ->assertSee('data-stock="40"', false);
    }

    public function test_a_line_tied_to_an_arrival_is_served_only_from_its_lots(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->manager)->post(route('admin.orders.store'), [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $this->product->id, 'arrival_id' => $this->newerArrival->id, 'quantity' => 6]],
        ]);
        $order = Order::sole();

        $this->assertSame($this->newerArrival->id, $order->items()->sole()->arrival_id);

        $this->post(route('admin.orders.validate', $order))->assertSessionHas('success');

        $this->assertSame(10, $this->olderBatch->refresh()->quantity);
        $this->assertSame(24, $this->newerBatch->refresh()->quantity);
        $this->get(route('admin.orders.show', $order))
            ->assertSee('Arrivage choisi : ')
            ->assertSee($this->newerArrival->label.' (lot '.$this->newerBatch->lot_number.') ×6');
        $this->get(route('admin.arrivals.show', $this->newerArrival))
            ->assertSee('Clients servis')
            ->assertSee($order->reference)
            ->assertSee($customer->name);
        $this->get(route('admin.arrivals.show', $this->olderArrival))
            ->assertDontSee($order->reference);
    }

    public function test_a_pending_order_shows_as_reserved_on_its_arrival(): void
    {
        $order = app(OrderService::class)->create(Customer::factory()->create(), null, $this->manager, [
            ['product_id' => $this->product->id, 'arrival_id' => $this->olderArrival->id, 'quantity' => 2],
        ]);

        $this->actingAs($this->manager)->get(route('admin.arrivals.show', $this->olderArrival))
            ->assertSee($order->reference)
            ->assertSee('Réservée');
    }

    public function test_validation_is_refused_when_the_chosen_arrival_lacks_stock_even_if_another_has_some(): void
    {
        $order = app(OrderService::class)->create(Customer::factory()->create(), null, $this->manager, [
            ['product_id' => $this->product->id, 'arrival_id' => $this->olderArrival->id, 'quantity' => 15],
        ]);

        $this->actingAs($this->manager)->post(route('admin.orders.validate', $order))
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, $this->olderArrival->label));

        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_an_arrival_that_never_brought_the_product_is_refused(): void
    {
        $emptyArrival = Arrival::factory()->create(['number' => 3]);

        $this->actingAs($this->manager)->post(route('admin.orders.store'), [
            'customer_id' => Customer::factory()->create()->id,
            'items' => [['product_id' => $this->product->id, 'arrival_id' => $emptyArrival->id, 'quantity' => 1]],
        ])->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'ne contient pas ce produit'));

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_a_product_cannot_come_from_two_arrivals_on_the_same_order(): void
    {
        $this->actingAs($this->manager)->post(route('admin.orders.store'), [
            'customer_id' => Customer::factory()->create()->id,
            'items' => [
                ['product_id' => $this->product->id, 'arrival_id' => $this->olderArrival->id, 'quantity' => 1],
                ['product_id' => $this->product->id, 'arrival_id' => $this->newerArrival->id, 'quantity' => 1],
            ],
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_correcting_a_validated_order_moves_the_line_to_another_arrival(): void
    {
        $orderService = app(OrderService::class);
        $customer = Customer::factory()->create();
        $order = $orderService->create($customer, null, $this->manager, [
            ['product_id' => $this->product->id, 'arrival_id' => $this->olderArrival->id, 'quantity' => 10],
        ]);
        $orderService->validate($order, $this->manager);

        $this->actingAs($this->manager)->get(route('admin.orders.edit', $order))
            ->assertOk()
            ->assertSee($this->olderArrival->label);

        $this->put(route('admin.orders.update', $order), [
            'customer_id' => $customer->id,
            'ordered_at' => today()->toDateString(),
            'items' => [['product_id' => $this->product->id, 'arrival_id' => $this->newerArrival->id, 'quantity' => 4]],
        ])->assertSessionHas('success');

        $this->assertSame(10, $this->olderBatch->refresh()->quantity);
        $this->assertSame(26, $this->newerBatch->refresh()->quantity);
        $this->assertSame($this->newerArrival->id, $order->items()->sole()->arrival_id);
    }
}
