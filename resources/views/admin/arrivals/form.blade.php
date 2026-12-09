@php($editing = $arrival->exists)
<x-layouts.app :title="$editing ? 'Modifier '.$arrival->label : 'Nouvel arrivage'">
  <x-page-head :title="$editing ? 'Modifier '.$arrival->label : 'Nouvel arrivage'"
    :subtitle="$editing ? null : 'Une commande fournisseur reçue en stock. Le numéro est attribué automatiquement (Commande 1, 2, 3... de l\'année).'"
    :breadcrumbs="['Arrivages' => route('admin.arrivals.index'), $editing ? 'Modifier' : 'Nouveau']" />

  <x-form-errors />

  <form method="POST" action="{{ $editing ? route('admin.arrivals.update', $arrival) : route('admin.arrivals.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <section class="card card-pad mb-3">
      <div class="row g-3">
        <div class="col-md-6">
          <x-select name="supplier_id" label="Fournisseur" :value="$arrival->supplier_id" :options="$suppliers->pluck('name', 'id')" placeholder="Non précisé" />
          <div class="form-text"><a href="{{ route('admin.suppliers.create') }}">Ajouter un fournisseur</a></div>
        </div>
        <div class="col-md-3"><x-input name="ordered_at" type="date" label="Commandé le" :value="$arrival->ordered_at?->toDateString()" /></div>
        <div class="col-md-3"><x-input name="received_at" type="date" label="Arrivé le" :value="$arrival->received_at?->toDateString()" :max="today()->toDateString()" required /></div>
        <div class="col-12"><x-textarea name="notes" label="Remarques" :value="$arrival->notes" /></div>
      </div>
    </section>

    <div class="form-actions">
      <a href="{{ $editing ? route('admin.arrivals.show', $arrival) : route('admin.arrivals.index') }}" class="btn btn-outline-secondary">Annuler</a>
      <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ $editing ? 'Enregistrer' : 'Créer l\'arrivage' }}</button>
    </div>
  </form>
</x-layouts.app>
