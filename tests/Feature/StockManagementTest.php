<?php

namespace Tests\Feature;

use App\Enums\CashEntryCategory;
use App\Enums\StockMovementType;
use App\Enums\TreasuryAccount;
use App\Models\Arrival;
use App\Models\CashEntry;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\User;
use App\Services\ArrivalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reception_creates_a_lot_and_increases_stock(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->create();

        $this->actingAs($manager)->post(route('admin.stock.entries.store'), [
            'product_id' => $product->id,
            'lot_number' => 'LOT-A1',
            'quantity' => 40,
            'expires_at' => today()->addYear()->toDateString(),
            'received_at' => today()->toDateString(),
        ])->assertRedirect(route('admin.products.show', $product));

        $this->assertSame(40, $product->refresh()->stock_quantity);
        $this->assertSame('LOT-A1', $product->batches()->sole()->lot_number);
        $this->assertSame(StockMovementType::Entry, $product->movements()->sole()->type);
    }

    public function test_a_reception_with_a_past_expiry_date_is_rejected(): void
    {
        $this->actingAs(User::factory()->manager()->create())->post(route('admin.stock.entries.store'), [
            'product_id' => Product::factory()->create()->id,
            'lot_number' => 'LOT-OLD',
            'quantity' => 5,
            'expires_at' => today()->subDay()->toDateString(),
            'received_at' => today()->toDateString(),
        ])->assertSessionHasErrors('expires_at');

        $this->assertDatabaseCount('stock_batches', 0);
    }

    public function test_inventory_adjustment_records_the_difference(): void
    {
        $batch = StockBatch::factory()->create(['quantity' => 30, 'quantity_received' => 30]);

        $this->actingAs(User::factory()->manager()->create())
            ->post(route('admin.stock.batches.adjust', $batch), ['counted_quantity' => 27, 'reason' => 'Inventaire'])
            ->assertSessionHas('success');

        $this->assertSame(27, $batch->refresh()->quantity);
        $this->assertSame(-3, $batch->product->movements()->sole()->quantity);
        $this->assertSame(27, $batch->product->refresh()->stock_quantity);
    }

    public function test_the_purchase_cost_of_a_received_lot_can_be_corrected_without_moving_stock(): void
    {
        $arrival = Arrival::factory()->create();
        $batch = StockBatch::factory()->create(['arrival_id' => $arrival->id, 'quantity' => 30, 'quantity_received' => 30, 'unit_cost' => 1000]);
        CashEntry::factory()->income(CashEntryCategory::OpeningBalance)->create(['account' => TreasuryAccount::Bank, 'amount' => 37500, 'entry_date' => today()->subYear()]);

        $this->actingAs(User::factory()->manager()->create())
            ->put(route('admin.stock.batches.cost', $batch), ['unit_cost' => 1250])
            ->assertSessionHas('success');

        $this->assertSame('1250.00', $batch->refresh()->unit_cost);
        $this->assertSame(30, $batch->quantity);
        $this->assertSame(0, $batch->product->movements()->count());
        $this->assertSame(37500.0, app(ArrivalService::class)->summary($arrival)['purchaseCost']);
    }

    public function test_a_negative_purchase_cost_is_rejected(): void
    {
        $batch = StockBatch::factory()->create(['unit_cost' => 1000]);

        $this->actingAs(User::factory()->manager()->create())
            ->put(route('admin.stock.batches.cost', $batch), ['unit_cost' => -5])
            ->assertSessionHasErrors('unit_cost');

        $this->assertSame('1000.00', $batch->refresh()->unit_cost);
    }

    public function test_the_sale_price_of_a_product_can_be_changed_after_it_was_saved(): void
    {
        $product = Product::factory()->create(['unit_price' => 2000]);

        $this->actingAs(User::factory()->manager()->create())
            ->put(route('admin.products.update', $product), [
                'reference' => $product->reference,
                'name' => $product->name,
                'unit' => $product->unit,
                'unit_price' => 2200,
                'alert_threshold' => $product->alert_threshold,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.show', $product));

        $this->assertSame('2200.00', $product->refresh()->unit_price);
    }

    public function test_writing_off_an_expired_lot_empties_it(): void
    {
        $batch = StockBatch::factory()->expired()->create(['quantity' => 12, 'quantity_received' => 12]);

        $this->actingAs(User::factory()->manager()->create())
            ->post(route('admin.stock.batches.write-off', $batch), ['reason' => 'Lot périmé'])
            ->assertSessionHas('success');

        $this->assertSame(0, $batch->refresh()->quantity);
        $this->assertSame(StockMovementType::Expired, $batch->product->movements()->sole()->type);
    }

    public function test_the_lots_to_watch_gather_expired_lots_and_lots_expiring_soon(): void
    {
        $expired = StockBatch::factory()->expired()->create(['lot_number' => 'LOT-PERIME']);
        StockBatch::factory()->create(['lot_number' => 'LOT-BIENTOT', 'expires_at' => today()->addDays(10)]);
        StockBatch::factory()->create(['lot_number' => 'LOT-LOINTAIN', 'expires_at' => today()->addYears(2)]);

        $this->actingAs(User::factory()->manager()->create())
            ->get(route('admin.stock.batches', ['expiry' => 'watch']))
            ->assertOk()
            ->assertSee($expired->lot_number)
            ->assertSee('LOT-BIENTOT')
            ->assertDontSee('LOT-LOINTAIN');
    }

    public function test_a_product_with_history_is_deactivated_instead_of_deleted(): void
    {
        $batch = StockBatch::factory()->create();

        $this->actingAs(User::factory()->manager()->create())->delete(route('admin.products.destroy', $batch->product));

        $this->assertModelExists($batch->product);
        $this->assertFalse($batch->product->refresh()->is_active);
    }

    public function test_a_product_on_an_order_is_deactivated_instead_of_deleted(): void
    {
        $item = OrderItem::factory()->create();

        $this->actingAs(User::factory()->manager()->create())
            ->delete(route('admin.products.destroy', $item->product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertModelExists($item->product);
        $this->assertFalse($item->product->refresh()->is_active);
    }
}
