<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Arrival;
use App\Models\Beneficiary;
use App\Models\CashEntry;
use App\Models\Category;
use App\Models\Customer;
use App\Models\ExpenseType;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ArrivalService;
use App\Services\OrderService;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every screen renders with the seeded data plus a supplier purchase, stock, orders and treasury operations.
 */
class PagesRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_back_office_pages_render(): void
    {
        $admin = User::where('email', 'admin@berex.test')->sole();
        $arrival = app(ArrivalService::class)->create([
            'supplier_id' => Supplier::factory()->create()->id,
            'account' => 'banque',
            'ordered_at' => today()->subWeek()->toDateString(),
            'received_at' => today()->toDateString(),
        ], $admin);
        $product = Product::factory()->for(Category::factory())->create();
        app(StockService::class)->receive($product, [
            'arrival_id' => $arrival->id, 'lot_number' => 'L-TEST-1', 'quantity' => 50, 'unit_cost' => 1000,
            'expires_at' => today()->addYear()->toDateString(), 'received_at' => today()->toDateString(),
        ], $admin);
        $expenseType = ExpenseType::query()->where('name', 'Loyer du magasin')->sole();
        CashEntry::factory()->create(['category' => $expenseType->category, 'expense_type_id' => $expenseType->id, 'beneficiary_id' => Beneficiary::first()->id]);
        CashEntry::factory()->income()->create();
        $customer = Customer::where('name', 'POLYCLINIQUE AVICENNES')->sole();
        $orderService = app(OrderService::class);
        $order = $orderService->create($customer, null, $admin, [['product_id' => $product->id, 'quantity' => 2]]);
        $paidOrder = $orderService->create($customer, null, $admin, [['product_id' => $product->id, 'quantity' => 3]]);
        $orderService->validate($paidOrder, $admin);
        $orderService->recordPayment($paidOrder->refresh(), ['amount' => 1000, 'method' => PaymentMethod::Cash->value, 'paid_at' => today()->toDateString()], $admin);

        $urls = [
            route('admin.dashboard'), route('admin.products.index'), route('admin.products.index', ['stock' => 'low']),
            route('admin.products.create'), route('admin.products.show', $product), route('admin.products.edit', $product),
            route('admin.categories.index'), route('admin.suppliers.index'), route('admin.suppliers.create'),
            route('admin.suppliers.edit', Supplier::first()), route('admin.stock.batches'), route('admin.stock.batches', ['expiry' => 'soon']),
            route('admin.stock.movements'), route('admin.stock.entries.create'), route('admin.customers.index'), route('admin.customers.index', ['type' => 'medecin']),
            route('admin.customers.create'), route('admin.customers.show', $customer), route('admin.customers.edit', $customer),
            route('admin.orders.index'), route('admin.orders.index', ['status' => 'en_attente']), route('admin.orders.create'),
            route('admin.orders.show', $order), route('admin.orders.show', $paidOrder), route('admin.orders.invoice', $paidOrder), route('admin.payments.index'),
            route('admin.users.index'), route('admin.users.create'), route('admin.users.edit', $admin), route('profile.edit'),
            route('admin.arrivals.index'), route('admin.arrivals.index', ['vue' => 'archives']), route('admin.arrivals.create'),
            route('admin.arrivals.show', Arrival::first()), route('admin.arrivals.edit', Arrival::first()),
            route('admin.stock.entries.create', ['arrival' => Arrival::first()->id]),
            route('admin.orders.edit', $order),
            route('admin.orders.index', ['payment' => 'unpaid']), route('admin.products.index', ['type' => 'sony']),
            route('admin.accounting.treasury'), route('admin.accounting.treasury', ['compte' => 'banque', 'du' => today()->subYear()->toDateString()]),
            route('admin.accounting.entries.index'), route('admin.accounting.entries.create'), route('admin.accounting.entries.create', ['type' => 'recette']),
            route('admin.accounting.entries.edit', CashEntry::first()), route('admin.accounting.suppliers'),
            route('admin.accounting.entries.edit', CashEntry::whereNull('expense_type_id')->first()),
            route('admin.accounting.entries.index', ['type' => 'depense']), route('admin.accounting.entries.index', ['type' => 'recette']),
            route('admin.expense-types.index'), route('admin.beneficiaries.index'),
            route('admin.accounting.income-statement'), route('admin.accounting.income-statement', ['du' => today()->startOfYear()->toDateString(), 'au' => today()->toDateString()]),
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_guest_pages_render(): void
    {
        $this->get(route('login'))->assertOk();
    }
}
