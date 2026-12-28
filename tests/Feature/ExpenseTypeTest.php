<?php

namespace Tests\Feature;

use App\Enums\CashEntryCategory;
use App\Models\Arrival;
use App\Models\ArrivalExpense;
use App\Models\CashEntry;
use App\Models\ExpenseType;
use App\Models\User;
use Database\Seeders\ExpenseTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_manage_types_of_charges(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get(route('admin.expense-types.index'))->assertForbidden();
        $this->actingAs($manager)->post(route('admin.expense-types.store'), ['name' => 'Internet', 'category' => 'telephone_internet'])->assertForbidden();
        $this->assertDatabaseCount('expense_types', 0);
    }

    public function test_administrators_add_a_type_of_charges_with_its_accounting_nature(): void
    {
        $admin = User::factory()->admin()->create();
        ExpenseType::factory()->create(['name' => 'Salaires']);

        $this->actingAs($admin)->post(route('admin.expense-types.store'), ['name' => 'Salaires', 'category' => 'apport'])
            ->assertSessionHasErrors(['name', 'category']);

        $this->actingAs($admin)->post(route('admin.expense-types.store'), ['name' => 'Internet', 'category' => 'telephone_internet'])
            ->assertSessionHas('success');

        $expenseType = ExpenseType::query()->where('name', 'Internet')->sole();
        $this->assertSame(CashEntryCategory::Telecom, $expenseType->category);
        $this->assertTrue($expenseType->is_active);
        $this->actingAs($admin)->get(route('admin.expense-types.index'))->assertOk()->assertSee('Internet');
    }

    public function test_a_new_nature_applies_to_the_expenses_already_recorded(): void
    {
        $expenseType = ExpenseType::factory()->create(['category' => CashEntryCategory::OtherExpense]);
        $entry = CashEntry::factory()->create(['category' => CashEntryCategory::OtherExpense, 'expense_type_id' => $expenseType->id]);
        $otherEntry = CashEntry::factory()->create(['category' => CashEntryCategory::OtherExpense]);

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.expense-types.update', $expenseType), [
            'name' => $expenseType->name, 'category' => 'retrait_exploitant', 'is_active' => '0',
        ])->assertSessionHas('success');

        $this->assertFalse($expenseType->refresh()->is_active);
        $this->assertSame(CashEntryCategory::OwnerWithdrawal, $entry->refresh()->category);
        $this->assertSame(CashEntryCategory::OtherExpense, $otherEntry->refresh()->category);
    }

    public function test_a_type_used_by_expenses_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $usedType = ExpenseType::factory()->create();
        CashEntry::factory()->create(['expense_type_id' => $usedType->id]);
        $unusedType = ExpenseType::factory()->create();

        $this->actingAs($admin)->delete(route('admin.expense-types.destroy', $usedType))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('admin.expense-types.destroy', $unusedType))->assertSessionHas('success');

        $this->assertModelExists($usedType);
        $this->assertModelMissing($unusedType);
    }

    public function test_a_type_used_by_an_arrival_cannot_be_deleted_nor_leave_the_profit(): void
    {
        $admin = User::factory()->admin()->create();
        $usedType = ExpenseType::factory()->create(['category' => CashEntryCategory::Transport]);
        ArrivalExpense::factory()->create(['expense_type_id' => $usedType->id]);

        $this->actingAs($admin)->get(route('admin.expense-types.index'))->assertOk()->assertSee('dont 1 sur arrivage');
        $this->actingAs($admin)->delete(route('admin.expense-types.destroy', $usedType))->assertSessionHas('error');
        $this->actingAs($admin)->put(route('admin.expense-types.update', $usedType), ['name' => $usedType->name, 'category' => 'retrait_exploitant'])
            ->assertSessionHas('error');

        $this->assertSame(CashEntryCategory::Transport, $usedType->refresh()->category);
    }

    public function test_a_type_used_by_an_expense_tied_to_an_arrival_cannot_leave_the_profit(): void
    {
        $admin = User::factory()->admin()->create();
        $usedType = ExpenseType::factory()->create(['category' => CashEntryCategory::Transport]);
        $entry = CashEntry::factory()->for($usedType)->for(Arrival::factory())->create(['category' => CashEntryCategory::Transport]);

        $this->actingAs($admin)->get(route('admin.expense-types.index'))->assertOk()->assertSee('dont 1 sur arrivage');
        $this->actingAs($admin)->put(route('admin.expense-types.update', $usedType), ['name' => $usedType->name, 'category' => 'retrait_exploitant'])
            ->assertSessionHas('error');

        $this->assertSame(CashEntryCategory::Transport, $usedType->refresh()->category);
        $this->assertSame(CashEntryCategory::Transport, $entry->refresh()->category);
    }

    public function test_a_refused_change_is_shown_again_on_its_type_and_not_in_the_creation_form(): void
    {
        ExpenseType::factory()->create(['name' => 'Transport']);
        $usedType = ExpenseType::factory()->create(['name' => 'Transit', 'category' => CashEntryCategory::Transport]);
        ArrivalExpense::factory()->create(['expense_type_id' => $usedType->id]);
        $this->actingAs(User::factory()->admin()->create());
        $refusedChanges = [
            'name already taken' => ['name' => 'Transport', 'category' => 'transport'],
            'nature leaving the profit' => ['name' => 'Transit maritime', 'category' => 'retrait_exploitant'],
        ];

        foreach ($refusedChanges as $case => $change) {
            $page = $this->from(route('admin.expense-types.index'))->followingRedirects()
                ->put(route('admin.expense-types.update', $usedType), ['editing' => $usedType->id, 'is_active' => '1', ...$change])
                ->assertOk()
                ->getContent();

            $this->assertMatchesRegularExpression('/id="expense-type-'.$usedType->id.'"[^>]*data-show-on-load/', $page, $case);
            $this->assertMatchesRegularExpression('/id="expense-type-name-'.$usedType->id.'" name="name"\s+value="'.$change['name'].'"/', $page, $case);
            $this->assertMatchesRegularExpression('/id="name" name="name"\s+required class="form-control"/', $page, $case);
        }

        $this->assertSame('Transit', $usedType->refresh()->name);
    }

    public function test_a_disabled_type_is_no_longer_offered_but_stays_on_its_expenses(): void
    {
        $admin = User::factory()->admin()->create();
        $disabledType = ExpenseType::factory()->inactive()->create(['name' => 'Ancien abonnement']);
        $entry = CashEntry::factory()->create(['expense_type_id' => $disabledType->id]);

        $this->actingAs($admin)->get(route('admin.accounting.entries.create'))->assertOk()->assertDontSee('Ancien abonnement');
        $this->actingAs($admin)->get(route('admin.accounting.entries.edit', $entry))->assertOk()->assertSee('Ancien abonnement');
    }

    public function test_the_seeder_imports_the_types_of_charges_of_the_previous_application(): void
    {
        ExpenseType::factory()->create(['name' => 'Salaires', 'category' => CashEntryCategory::OtherExpense]);

        $this->seed(ExpenseTypeSeeder::class);
        $this->seed(ExpenseTypeSeeder::class);

        $this->assertDatabaseCount('expense_types', 16);
        $this->assertSame(CashEntryCategory::Rent, ExpenseType::query()->where('name', 'Loyer du magasin')->sole()->category);
        $this->assertSame(CashEntryCategory::OwnerWithdrawal, ExpenseType::query()->where('name', 'Médicament papa')->sole()->category);
        $this->assertSame(CashEntryCategory::OtherExpense, ExpenseType::query()->where('name', 'Salaires')->sole()->category);
    }
}
