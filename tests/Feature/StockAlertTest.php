<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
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
        $product->forceFill(['stock_quantity' => 480]);

        $mail = (new StockAlertNotification($product, StockAlertNotification::LOW_STOCK))->toMail(User::factory()->make(['name' => 'Isaac']));

        $this->assertSame('Stock faible : Papier Sony UPP-110S (480 rouleaux)', $mail->subject);
        $this->assertSame('Bonjour Isaac,', $mail->greeting);
    }

    private function validateSaleOf(Product $product, int $quantity, User $user): void
    {
        $orderService = app(OrderService::class);
        $order = $orderService->create(Customer::factory()->create(), null, $user, [['product_id' => $product->id, 'quantity' => $quantity]]);
        $orderService->validate($order, $user);
    }
}
