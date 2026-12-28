<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CustomerType;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['type' => ['nullable', Rule::enum(CustomerType::class)]]);

        return view('admin.customers.index', [
            'customers' => Customer::query()
                ->withCount(['contacts', 'orders'])
                ->withSum(['orders' => fn ($query) => $query->where('status', '!=', OrderStatus::Cancelled)], 'total_amount')
                ->search($request->query('q'))
                ->when($request->query('type'), fn ($query, $type) => $query->where('type', $type))
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'types' => CustomerType::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.customers.form', [
            'customer' => new Customer([
                'type' => CustomerType::tryFrom((string) $request->query('type')) ?? CustomerType::Clinic,
                'is_active' => true,
            ]),
            'types' => CustomerType::cases(),
        ]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->validated());

        return redirect()->route('admin.customers.show', $customer)->with('success', $customer->isClinic() ? 'Centre de santé créé. Ajoutez les personnes qui passent commande pour lui.' : 'Client créé.');
    }

    public function show(Customer $customer): View
    {
        return view('admin.customers.show', [
            'customer' => $customer,
            'contacts' => $customer->contacts()->withCount('orders')->orderByDesc('is_active')->orderBy('name')->get(),
            'orders' => $customer->orders()->with('contact')->withSum('payments', 'amount')->latest('ordered_at')->latest('id')->paginate(10),
            'totals' => [
                'ordered' => (float) $customer->orders()->where('status', '!=', OrderStatus::Cancelled)->sum('total_amount'),
                'count' => $customer->orders()->count(),
            ],
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('admin.customers.form', ['customer' => $customer, 'types' => CustomerType::cases()]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Client mis à jour.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->orders()->exists()) {
            $customer->update(['is_active' => false]);

            return redirect()->route('admin.customers.index')->with('success', 'Ce client a des commandes : son compte a été désactivé au lieu d\'être supprimé.');
        }

        $customer->delete();

        return redirect()->route('admin.customers.index')->with('success', 'Client supprimé.');
    }
}
