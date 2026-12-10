<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_roll_alert_threshold_starts_at_500(): void
    {
        $this->assertSame(500, Setting::rollAlertThreshold());

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Seuil d\'alerte des rouleaux')
            ->assertSee('value="500"', false);
    }

    public function test_changing_the_roll_alert_threshold_applies_it_to_every_roll_product_only(): void
    {
        $roll = Product::factory()->create(['unit' => 'rouleau', 'alert_threshold' => 500]);
        $otherRoll = Product::factory()->create(['unit' => 'rouleau', 'alert_threshold' => 120]);
        $box = Product::factory()->create(['unit' => 'boîte', 'alert_threshold' => 10]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.update'), ['roll_alert_threshold' => 300])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success');

        $this->assertSame(300, Setting::rollAlertThreshold());
        $this->assertSame(300, $roll->refresh()->alert_threshold);
        $this->assertSame(300, $otherRoll->refresh()->alert_threshold);
        $this->assertSame(10, $box->refresh()->alert_threshold);
    }

    public function test_the_roll_alert_threshold_must_be_a_positive_whole_number(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.update'), ['roll_alert_threshold' => -5])
            ->assertSessionHasErrors('roll_alert_threshold');

        $this->assertSame(500, Setting::rollAlertThreshold());
    }

    public function test_only_administrators_can_change_the_settings(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($manager)->put(route('admin.settings.update'), ['roll_alert_threshold' => 10])->assertForbidden();

        $this->assertSame(500, Setting::rollAlertThreshold());
    }
}
