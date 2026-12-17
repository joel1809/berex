<?php

namespace Tests\Feature;

use App\Enums\CustomerType;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_register_a_doctor(): void
    {
        $this->actingAs(User::factory()->create())->post(route('admin.customers.store'), [
            'type' => CustomerType::Doctor->value,
            'name' => 'DR BUYO',
        ])->assertSessionHas('success', 'Client créé.');

        $this->assertSame(CustomerType::Doctor, Customer::query()->sole()->type);
    }

    public function test_customers_can_be_filtered_by_type(): void
    {
        Customer::factory()->doctor()->create(['name' => 'DR SEGUELA']);
        Customer::factory()->clinic()->create(['name' => 'CLINIQUE HOPE']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.customers.index', ['type' => CustomerType::Doctor->value]))
            ->assertOk()
            ->assertSee('DR SEGUELA')
            ->assertDontSee('CLINIQUE HOPE');
    }

    public function test_the_dashboard_counts_customers_by_type(): void
    {
        Customer::factory()->clinic()->count(2)->create();
        Customer::factory()->doctor()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('2 centres de santé · 1 médecin · 0 particulier');
    }
}
