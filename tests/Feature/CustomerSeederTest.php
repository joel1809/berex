<?php

namespace Tests\Feature;

use App\Enums\CustomerType;
use App\Models\Customer;
use Database\Seeders\CustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_the_active_customers_of_the_previous_application(): void
    {
        $this->seed(CustomerSeeder::class);

        $this->assertDatabaseCount('customers', 67);
        $this->assertSame(42, Customer::query()->where('type', CustomerType::Clinic)->count());
        $this->assertSame(16, Customer::query()->where('type', CustomerType::Doctor)->count());
        $this->assertSame(9, Customer::query()->where('type', CustomerType::Individual)->count());

        $customer = Customer::query()->where('name', 'POLYCLINIQUE AVICENNES')->sole();
        $this->assertSame(CustomerType::Clinic, $customer->type);
        $this->assertSame('0172447615', $customer->phone);
        $this->assertTrue($customer->is_active);
        $this->assertSame('2026-02-10 22:41:36', $customer->created_at->toDateTimeString());
    }

    public function test_deleted_customers_are_left_out_and_names_are_tidied(): void
    {
        $this->seed(CustomerSeeder::class);

        $this->assertDatabaseMissing('customers', ['name' => 'clinique sery']);
        $this->assertDatabaseHas('customers', ['name' => 'HOPTAL MILITAIRE D ABIDJAN']);
        $this->assertSame(1, Customer::query()->where('name', 'DR BOUAKE')->count());
    }

    public function test_running_it_again_leaves_existing_customers_untouched(): void
    {
        $existing = Customer::factory()->create(['name' => 'SIPOREX', 'type' => CustomerType::Individual, 'phone' => '0101010101']);

        $this->seed(CustomerSeeder::class);
        $this->seed(CustomerSeeder::class);

        $this->assertDatabaseCount('customers', 67);
        $existing->refresh();
        $this->assertSame(CustomerType::Individual, $existing->type);
        $this->assertSame('0101010101', $existing->phone);
    }
}
