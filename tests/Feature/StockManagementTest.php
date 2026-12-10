<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\User;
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

    public function test_writing_off_an_expired_lot_empties_it(): void
    {
        $batch = StockBatch::factory()->expired()->create(['quantity' => 12, 'quantity_received' => 12]);

        $this->actingAs(User::factory()->manager()->create())
            ->post(route('admin.stock.batches.write-off', $batch), ['reason' => 'Lot périmé'])
            ->assertSessionHas('success');

        $this->assertSame(0, $batch->refresh()->quantity);
        $this->assertSame(StockMovementType::Expired, $batch->product->movements()->sole()->type);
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
