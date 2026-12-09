<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_add_a_requester_to_a_clinic(): void
    {
        $clinic = Customer::factory()->clinic()->create();

        $this->actingAs(User::factory()->create())->post(route('admin.customers.contacts.store', $clinic), [
            'name' => 'Paul Ndongo',
            'job_title' => 'Infirmier major',
        ])->assertSessionHas('success');

        $contact = $clinic->contacts()->sole();
        $this->assertSame('Paul Ndongo', $contact->name);
        $this->assertTrue($contact->is_active);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_a_requester_cannot_be_edited_through_another_customer(): void
    {
        $contact = CustomerContact::factory()->create();
        $otherCustomer = Customer::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('admin.customers.contacts.update', [$otherCustomer, $contact]), ['name' => 'Changé'])
            ->assertNotFound();

        $this->assertNotSame('Changé', $contact->refresh()->name);
    }

    public function test_a_requester_with_orders_is_deactivated_instead_of_deleted(): void
    {
        $contact = CustomerContact::factory()->create();
        Order::factory()->for($contact->customer)->create(['contact_id' => $contact->id]);

        $this->actingAs(User::factory()->create())->delete(route('admin.customers.contacts.destroy', [$contact->customer, $contact]));

        $this->assertModelExists($contact);
        $this->assertFalse($contact->refresh()->is_active);
    }

    public function test_a_requester_without_orders_is_deleted(): void
    {
        $contact = CustomerContact::factory()->create();

        $this->actingAs(User::factory()->create())->delete(route('admin.customers.contacts.destroy', [$contact->customer, $contact]));

        $this->assertModelMissing($contact);
    }
}
