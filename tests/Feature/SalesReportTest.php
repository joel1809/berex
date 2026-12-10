<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\User;
use App\Services\OrderService;
use App\Services\SalesReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_revenue_profit_collections_and_debtors_follow_validated_sales(): void
    {
        $this->travelTo('2027-05-20');
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        StockBatch::factory()->for($product)->create(['quantity' => 100, 'quantity_received' => 100, 'unit_cost' => 600]);
        $payingClinic = Customer::factory()->clinic()->create();
        $debtorClinic = Customer::factory()->clinic()->create();
        $orderService = app(OrderService::class);

        $paid = $orderService->create($payingClinic, null, $manager, [['product_id' => $product->id, 'quantity' => 10]], ['ordered_at' => '2027-05-02']);
        $orderService->validate($paid, $manager);
        $orderService->recordPayment($paid->refresh(), ['amount' => 10000, 'method' => 'especes', 'paid_at' => '2027-05-03'], $manager);

        $unpaid = $orderService->create($debtorClinic, null, $manager, [['product_id' => $product->id, 'quantity' => 5]], ['ordered_at' => '2027-05-10']);
        $orderService->validate($unpaid, $manager);
        $orderService->recordPayment($unpaid->refresh(), ['amount' => 1000, 'method' => 'especes', 'paid_at' => '2027-05-10'], $manager);

        $orderService->create($debtorClinic, null, $manager, [['product_id' => $product->id, 'quantity' => 50]], ['ordered_at' => '2027-05-11']);
        $lastMonth = $orderService->create($payingClinic, null, $manager, [['product_id' => $product->id, 'quantity' => 1]], ['ordered_at' => '2027-04-30']);
        $orderService->validate($lastMonth, $manager);

        $report = app(SalesReportService::class);
        $from = now()->startOfMonth();

        $this->assertSame(15000.0, $report->revenue($from, now()));
        $this->assertSame(9000.0, $report->costOfGoodsSold($from, now()));
        $this->assertSame(6000.0, $report->grossProfit($from, now()));
        $this->assertSame(11000.0, $report->collected($from, now()));
        $this->assertSame(5000.0, $report->outstanding());

        $debtors = $report->debtors();
        $this->assertCount(2, $debtors);
        $this->assertTrue($debtors[0]['customer']->is($debtorClinic));
        $this->assertSame(4000.0, $debtors[0]['due']);

        $this->actingAs($manager)->get(route('admin.dashboard'))->assertOk()->assertSee($debtorClinic->name);
    }

    public function test_a_deposit_on_an_order_not_yet_validated_counts_as_collected(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        $orderService = app(OrderService::class);
        $order = $orderService->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 3]]);

        $orderService->recordPayment($order->refresh(), ['amount' => 1000, 'method' => 'especes', 'paid_at' => today()->subDay()->toDateString()], $manager);

        $this->assertSame(1000.0, app(SalesReportService::class)->collected(today()->subDay(), now()));
        $this->assertSame(0.0, app(SalesReportService::class)->revenue(today()->subDay(), now()));
    }

    public function test_the_order_list_can_show_only_unpaid_sales(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        StockBatch::factory()->for($product)->create(['quantity' => 10, 'quantity_received' => 10]);
        $orderService = app(OrderService::class);
        $settled = $orderService->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 1]]);
        $orderService->validate($settled, $manager);
        $orderService->recordPayment($settled->refresh(), ['amount' => 1000, 'method' => 'especes', 'paid_at' => today()->toDateString()], $manager);
        $owed = $orderService->create(Customer::factory()->create(), null, $manager, [['product_id' => $product->id, 'quantity' => 1]]);
        $orderService->validate($owed, $manager);

        $this->actingAs($manager)->get(route('admin.orders.index', ['payment' => 'unpaid']))
            ->assertOk()
            ->assertSee($owed->refresh()->reference)
            ->assertDontSee($settled->refresh()->reference);
    }
}
