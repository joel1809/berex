<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_the_administrator_and_the_imported_data_without_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(UserRole::Admin, User::query()->sole()->role);
        $this->assertDatabaseCount('customers', 67);
        $this->assertDatabaseCount('expense_types', 16);
        $this->assertDatabaseCount('beneficiaries', 15);

        foreach (['customer_contacts', 'products', 'categories', 'suppliers', 'arrivals', 'stock_batches', 'orders', 'payments', 'cash_entries', 'cash_transfers', 'supplier_payments'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
    }
}
