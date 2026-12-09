<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerContactRequest;
use App\Models\Customer;
use App\Models\CustomerContact;
use Illuminate\Http\RedirectResponse;

/**
 * People who order on behalf of a customer (clinic buyers).
 */
class CustomerContactController extends Controller
{
    public function store(CustomerContactRequest $request, Customer $customer): RedirectResponse
    {
        $customer->contacts()->create($request->validated());

        return back()->with('success', 'Demandeur ajouté.');
    }

    public function update(CustomerContactRequest $request, Customer $customer, CustomerContact $contact): RedirectResponse
    {
        $contact->update($request->validated());

        return back()->with('success', 'Demandeur mis à jour.');
    }

    public function destroy(Customer $customer, CustomerContact $contact): RedirectResponse
    {
        if ($contact->orders()->exists()) {
            $contact->update(['is_active' => false]);

            return back()->with('success', 'Ce demandeur a déjà passé des commandes : il a été désactivé au lieu d\'être supprimé.');
        }

        $contact->delete();

        return back()->with('success', 'Demandeur supprimé.');
    }
}
