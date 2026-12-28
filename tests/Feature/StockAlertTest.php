<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\User;
use App\Notifications\StockAlertNotification;
use App\Services\OrderService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StockAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_are_emailed_once_when_a_sale_brings_a_product_down_to_its_threshold(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $inactive = User::factory()->create(['is_active' => false]);
        $product = Product::factory()->create(['alert_threshold' => 500]);
        app(StockService::class)->receive($product, ['lot_number' => fake()->unique()->bothify('LOT-####'), 'quantity' => 300], null);
        app(StockService::class)->receive($product, ['lot_number' => fake()->unique()->bothify('LOT-####'), 'quantity' => 300], null);
        Notification::fake();

        $this->validateSaleOf($product, 400, $manager);

        Notification::assertSentTo([$admin, $manager], StockAlertNotification::class, fn (StockAlertNotification $alert): bool => $alert->level === StockAlertNotification::LOW_STOCK && $alert->product->is($product));
        Notification::assertNotSentTo($inactive, StockAlertNotification::class);
        Notification::assertSentTimes(StockAlertNotification::class, 2);
    }

    public function test_running_out_sends_a_stock_out_alert(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create(['alert_threshold' => 500]);
        app(StockService::class)->receive($product, ['lot_number' => fake()->unique()->bothify('LOT-####'), 'quantity' => 600], null);
        Notification::fake();

        $this->validateSaleOf($product, 600, $manager);

        Notification::assertSentTo($manager, StockAlertNotification::class, fn (StockAlertNotification $alert): bool => $alert->level === StockAlertNotification::OUT_OF_STOCK);
        Notification::assertSentTimes(StockAlertNotification::class, 1);
    }

    public function test_the_alert_threshold_of_a_roll_product_can_be_changed_and_the_alert_follows_it(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create(['unit' => 'rouleau', 'alert_threshold' => 500]);
        app(StockService::class)->receive($product, ['lot_number' => fake()->unique()->bothify('LOT-####'), 'quantity' => 600], null);

        $this->actingAs($manager)->put(route('admin.products.update', $product), [
            'reference' => $product->reference,
            'name' => $product->name,
            'unit' => 'rouleau',
            'unit_price' => $product->unit_price,
            'alert_threshold' => 300,
            'is_active' => '1',
        ])->assertRedirect(route('admin.products.show', $product));
        $this->assertSame(300, $product->refresh()->alert_threshold);
        Notification::fake();

        $this->validateSaleOf($product, 150, $manager);
        Notification::assertNothingSent();

        $this->validateSaleOf($product, 200, $manager);
        Notification::assertSentTo($manager, StockAlertNotification::class, fn (StockAlertNotification $alert): bool => $alert->level === StockAlertNotification::LOW_STOCK);
    }

    public function test_no_new_alert_while_the_stock_stays_under_the_threshold(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create(['alert_threshold' => 500]);
        app(StockService::class)->receive($product, ['lot_number' => fake()->unique()->bothify('LOT-####'), 'quantity' => 400], null);
        Notification::fake();

        $this->validateSaleOf($product, 10, $manager);

        Notification::assertNothingSent();
    }

    public function test_the_alert_email_names_the_product_and_its_remaining_stock(): void
    {
        $product = Product::factory()->create(['name' => 'Papier Sony UPP-110S', 'unit' => 'rouleau', 'alert_threshold' => 500]);
        StockBatch::factory()->for($product)->create(['quantity' => 480]);
        StockBatch::factory()->for($product)->expired()->create(['quantity' => 70]);

        $mail = (new StockAlertNotification($product, StockAlertNotification::LOW_STOCK))->toMail(User::factory()->make(['name' => 'Isaac']));

        $this->assertSame('Stock faible : Papier Sony UPP-110S (480 rouleaux)', $mail->subject);
        $this->assertSame('Bonjour Isaac,', $mail->greeting);
    }

    public function test_expired_lots_do_not_hide_a_low_stock(): void
    {
        $low = $this->productWithLots(sellable: 5, expired: 100);
        $enough = $this->productWithLots(sellable: 50, expired: 100);

        $this->actingAs(User::factory()->manager()->create())->get(route('admin.products.index', ['stock' => 'low']))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['low'] === 1 && $stats['out'] === 0)
            ->assertSee($low->name)
            ->assertDontSee($enough->name)
            ->assertSeeText('dont 100 périmé(s)')
            ->assertSeeText('1 produit(s) en stock faible');
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('lowStockProducts', fn ($products): bool => $products->modelKeys() === [$low->id])
            ->assertSeeText('5 boîtes');
        $this->get(route('admin.products.show', $low))->assertOk()->assertSeeText('Stock faible');
    }

    public function test_a_product_with_only_expired_lots_is_out_of_stock(): void
    {
        $expired = $this->productWithLots(sellable: 0, expired: 100);
        $available = $this->productWithLots(sellable: 5, expired: 0);

        $this->actingAs(User::factory()->manager()->create())->get(route('admin.products.index', ['stock' => 'out']))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['low'] === 1 && $stats['out'] === 1)
            ->assertSee($expired->name)
            ->assertDontSee($available->name);
        $this->assertSame('Rupture', $expired->stockLabel());
    }

    public function test_a_lot_stops_counting_the_day_after_its_expiry_date(): void
    {
        $product = Product::factory()->create(['alert_threshold' => 10]);
        app(StockService::class)->receive($product, ['lot_number' => 'L1', 'quantity' => 100, 'expires_at' => today()->toDateString()], null);

        $this->assertSame('En stock', $product->stockLabel());
        $this->assertFalse(Product::query()->lowStock()->exists());

        $this->travel(1)->days();

        $this->assertSame('Rupture', $product->stockLabel());
        $this->assertTrue(Product::query()->lowStock()->exists());
    }

    public function test_a_sale_alerts_the_staff_on_what_is_left_to_sell_without_the_expired_lots(): void
    {
        $manager = User::factory()->manager()->create();
        $product = $this->productWithLots(sellable: 15, expired: 100);
        Notification::fake();

        $this->validateSaleOf($product, 8, $manager);

        Notification::assertSentTo($manager, StockAlertNotification::class, fn (StockAlertNotification $alert): bool => $alert->level === StockAlertNotification::LOW_STOCK
            && $alert->toMail($manager)->subject === "Stock faible : {$product->name} (7 boîtes)");
    }

    public function test_removing_an_expired_lot_sends_no_alert(): void
    {
        $manager = User::factory()->manager()->create();
        $product = $this->productWithLots(sellable: 5, expired: 100);
        Notification::fake();

        app(StockService::class)->writeOff($product->batches()->whereDate('expires_at', '<', today())->sole(), 'Lot périmé', $manager);

        $this->assertSame(5, $product->refresh()->stock_quantity);
        Notification::assertNothingSent();
    }

    private function productWithLots(int $sellable, int $expired): Product
    {
        $product = Product::factory()->create(['alert_threshold' => 10]);

        foreach (['VALIDE' => [$sellable, today()->addYear()], 'PERIME' => [$expired, today()->subDay()]] as $lotNumber => [$quantity, $expiresAt]) {
            if ($quantity > 0) {
                app(StockService::class)->receive($product, ['lot_number' => $lotNumber, 'quantity' => $quantity, 'expires_at' => $expiresAt->toDateString()], null);
            }
        }

        return $product;
    }

    private function validateSaleOf(Product $product, int $quantity, User $user): void
    {
        $orderService = app(OrderService::class);
        $order = $orderService->create(Customer::factory()->create(), null, $user, [['product_id' => $product->id, 'quantity' => $quantity]]);
        $orderService->validate($order, $user);
    }
}
