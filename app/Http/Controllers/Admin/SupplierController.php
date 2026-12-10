<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $term = $request->query('q');

        return view('admin.suppliers.index', [
            'suppliers' => Supplier::query()
                ->withCount('batches')
                ->when($term, fn ($query) => $query->where(fn ($inner) => $inner
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('contact_name', 'like', "%{$term}%")))
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.suppliers.form', ['supplier' => new Supplier]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        Supplier::create($request->validated());

        return redirect()->route('admin.suppliers.index')->with('success', 'Fournisseur ajouté.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('admin.suppliers.form', ['supplier' => $supplier]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return redirect()->route('admin.suppliers.index')->with('success', 'Fournisseur modifié.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->payments()->exists() || $supplier->batches()->exists() || $supplier->arrivals()->exists()) {
            throw new BusinessRuleException('Ce fournisseur a des arrivages, des lots ou des paiements enregistrés : il ne peut pas être supprimé.');
        }

        $supplier->delete();

        return redirect()->route('admin.suppliers.index')->with('success', 'Fournisseur supprimé.');
    }
}
