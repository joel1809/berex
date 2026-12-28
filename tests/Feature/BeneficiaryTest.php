<?php

namespace Tests\Feature;

use App\Enums\BeneficiaryType;
use App\Models\Beneficiary;
use App\Models\CashEntry;
use App\Models\User;
use Database\Seeders\BeneficiarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeneficiaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_manage_beneficiaries(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get(route('admin.beneficiaries.index'))->assertForbidden();
        $this->actingAs($manager)->post(route('admin.beneficiaries.store'), ['name' => 'Isaac', 'type' => 'salarie'])->assertForbidden();
        $this->assertDatabaseCount('beneficiaries', 0);
    }

    public function test_administrators_add_and_edit_a_beneficiary(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.beneficiaries.store'), ['name' => 'Isaac', 'type' => 'inconnu'])
            ->assertSessionHasErrors('type');
        $this->actingAs($admin)->post(route('admin.beneficiaries.store'), ['name' => 'Isaac', 'type' => 'salarie'])
            ->assertSessionHas('success');

        $beneficiary = Beneficiary::query()->sole();
        $this->assertSame(BeneficiaryType::Employee, $beneficiary->type);

        $this->actingAs($admin)->put(route('admin.beneficiaries.update', $beneficiary), ['name' => 'Isaac K.', 'type' => 'salarie', 'is_active' => '0'])
            ->assertSessionHas('success');
        $beneficiary->refresh();
        $this->assertSame('Isaac K.', $beneficiary->name);
        $this->assertFalse($beneficiary->is_active);
        $this->actingAs($admin)->get(route('admin.beneficiaries.index'))->assertOk()->assertSee('Isaac K.');
    }

    public function test_a_refused_rename_is_shown_again_on_its_beneficiary_and_not_in_the_creation_form(): void
    {
        Beneficiary::factory()->create(['name' => 'Isaac']);
        $beneficiary = Beneficiary::factory()->create(['name' => 'Awa', 'type' => BeneficiaryType::Employee, 'is_active' => true]);

        $page = $this->actingAs(User::factory()->admin()->create())->from(route('admin.beneficiaries.index'))->followingRedirects()
            ->put(route('admin.beneficiaries.update', $beneficiary), ['editing' => $beneficiary->id, 'name' => 'Isaac', 'type' => 'salarie', 'is_active' => '0'])
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/id="beneficiary-'.$beneficiary->id.'"[^>]*data-show-on-load/', $page);
        $this->assertMatchesRegularExpression('/id="beneficiary-name-'.$beneficiary->id.'" name="name"\s+value="Isaac"\s+required class="form-control is-invalid"/', $page);
        $this->assertDoesNotMatchRegularExpression('/id="beneficiary-active-'.$beneficiary->id.'"[^>]*checked/', $page);
        $this->assertMatchesRegularExpression('/id="name" name="name"\s+required class="form-control"/', $page);
        $this->assertSame('Awa', $beneficiary->refresh()->name);
    }

    public function test_a_beneficiary_who_was_paid_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $paidBeneficiary = Beneficiary::factory()->create();
        CashEntry::factory()->create(['beneficiary_id' => $paidBeneficiary->id]);
        $unpaidBeneficiary = Beneficiary::factory()->create();

        $this->actingAs($admin)->delete(route('admin.beneficiaries.destroy', $paidBeneficiary))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('admin.beneficiaries.destroy', $unpaidBeneficiary))->assertSessionHas('success');

        $this->assertModelExists($paidBeneficiary);
        $this->assertModelMissing($unpaidBeneficiary);
    }

    public function test_the_seeder_imports_the_beneficiaries_of_the_previous_application(): void
    {
        $this->seed(BeneficiarySeeder::class);
        $this->seed(BeneficiarySeeder::class);

        $this->assertDatabaseCount('beneficiaries', 15);
        $this->assertSame(BeneficiaryType::Family, Beneficiary::query()->where('name', 'Parents')->sole()->type);
        $this->assertSame(BeneficiaryType::Employee, Beneficiary::query()->where('name', 'Osée')->sole()->type);
    }
}
