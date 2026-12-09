@php($editing = $supplier->exists)
<x-layouts.app :title="$editing ? 'Modifier le fournisseur' : 'Nouveau fournisseur'">
  <x-page-head :title="$editing ? 'Modifier le fournisseur' : 'Nouveau fournisseur'" :breadcrumbs="['Fournisseurs' => route('admin.suppliers.index'), $editing ? 'Modifier' : 'Nouveau']" />
  <x-form-errors />
  <form method="POST" action="{{ $editing ? route('admin.suppliers.update', $supplier) : route('admin.suppliers.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif
    <section class="card card-pad mb-3">
      <div class="row g-3">
        <div class="col-md-6"><x-input name="name" label="Nom" :value="$supplier->name" required /></div>
        <div class="col-md-6"><x-input name="contact_name" label="Personne à contacter" :value="$supplier->contact_name" /></div>
        <div class="col-md-6"><x-input name="email" type="email" label="E-mail" :value="$supplier->email" /></div>
        <div class="col-md-6"><x-input name="phone" type="tel" label="Téléphone" :value="$supplier->phone" /></div>
        <div class="col-12"><x-input name="address" label="Adresse" :value="$supplier->address" /></div>
        <div class="col-12"><x-textarea name="notes" label="Notes" :value="$supplier->notes" /></div>
      </div>
    </section>
    <div class="form-actions">
      <a href="{{ route('admin.suppliers.index') }}" class="btn btn-outline-secondary">Annuler</a>
      <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
    </div>
  </form>
</x-layouts.app>
