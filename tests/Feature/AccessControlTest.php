<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
