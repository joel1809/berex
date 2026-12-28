<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_there_is_no_public_sign_up(): void
    {
        $this->get('/inscription')->assertNotFound();
        $this->get(route('login'))->assertOk()->assertDontSee('Créer un compte');
    }

    public function test_staff_land_on_the_dashboard(): void
    {
        $this->actingAs(User::factory()->manager()->create())->get(route('home'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_only_administrators_manage_staff_accounts(): void
    {
        $this->actingAs(User::factory()->manager()->create())->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.index'))->assertOk();
    }

    public function test_only_administrators_see_the_accounting_and_administration_entries_of_the_menu(): void
    {
        $adminOnlyUrls = [
            route('admin.accounting.entries.index', ['type' => 'depense']),
            route('admin.accounting.treasury'),
            route('admin.expense-types.index'),
            route('admin.beneficiaries.index'),
            route('admin.users.index'),
        ];

        $managerPage = $this->actingAs(User::factory()->manager()->create())->get(route('admin.dashboard'))
            ->assertSee(route('admin.suppliers.index'), false)
            ->assertSee('<span class="nav-label">Dashboard</span>', false);
        foreach ($adminOnlyUrls as $url) {
            $managerPage->assertDontSee('href="'.$url.'"', false);
        }

        $adminPage = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));
        foreach ($adminOnlyUrls as $url) {
            $adminPage->assertSee('href="'.$url.'"', false);
        }
    }

    public function test_disabled_users_cannot_sign_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_disabled_user_is_signed_out_on_next_request(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_array_query_parameters_are_ignored_instead_of_failing(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('search', ['q' => ['ab']]))->assertOk()->assertExactJson([]);
        $this->actingAs($admin)->get(route('admin.products.index', ['q' => ['a']]))->assertOk();
        $this->actingAs($admin)->get(route('admin.orders.index', ['q' => ['a']]))->assertOk();
        $this->actingAs($admin)->get(route('admin.customers.index', ['q' => ['a'], 'type' => ['x']]))->assertOk();
        $this->actingAs($admin)->get(route('admin.stock.batches', ['q' => ['a']]))->assertOk();
        $this->actingAs($admin)->get(route('admin.payments.index', ['q' => ['a']]))->assertOk();
    }

    public function test_pages_cannot_be_framed_by_other_sites(): void
    {
        $this->get(route('login'))
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'")
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_browsers_are_told_to_stay_on_https_only_when_the_site_is_served_over_https(): void
    {
        $this->get('https://localhost/connexion')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://localhost/connexion')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_guessing_the_current_password_from_an_open_session_is_limited(): void
    {
        $this->actingAs(User::factory()->create());
        $attempt = ['current_password' => 'faux', 'password' => 'nouveau-mot-de-passe', 'password_confirmation' => 'nouveau-mot-de-passe'];

        foreach (range(1, 6) as $ignored) {
            $this->put(route('profile.password'), $attempt)->assertSessionHasErrors('current_password');
        }

        $this->put(route('profile.password'), $attempt)->assertTooManyRequests();
    }

    public function test_administrators_changing_their_own_password_from_the_staff_page_stay_signed_in(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post(route('login'), ['email' => $admin->email, 'password' => 'password'])->assertRedirect();
        $this->get(route('admin.users.index'))->assertOk();
        $this->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'admin', 'is_active' => 1, 'password' => 'nouveau-mot-de-passe',
        ])->assertSessionHas('success');
        Auth::forgetGuards();

        $this->get(route('admin.users.index'))->assertOk();
    }

    public function test_changing_a_password_signs_out_the_other_sessions_but_keeps_the_current_one(): void
    {
        $user = User::factory()->manager()->create(['password' => 'ancien-mot-de-passe']);
        $oldSessionHash = Auth::guard('web')->hashPasswordForCookie($user->password);

        $this->actingAs($user)
            ->withSession(['password_hash_web' => $oldSessionHash])
            ->put(route('profile.password'), [
                'current_password' => 'ancien-mot-de-passe',
                'password' => 'nouveau-mot-de-passe',
                'password_confirmation' => 'nouveau-mot-de-passe',
            ])
            ->assertSessionHasNoErrors();

        $this->get(route('admin.dashboard'))->assertOk();

        $this->withSession(['password_hash_web' => $oldSessionHash])
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_password_reset_by_an_administrator_signs_the_user_out(): void
    {
        $user = User::factory()->manager()->create();
        $oldSessionHash = Auth::guard('web')->hashPasswordForCookie($user->password);

        $user->update(['password' => 'mot-de-passe-reinitialise']);

        $this->actingAs($user)
            ->withSession(['password_hash_web' => $oldSessionHash])
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
