@php($editing = $customer->exists)
<x-layouts.app :title="$editing ? 'Modifier '.$customer->name : 'Nouveau client'">
  <x-page-head :title="$editing ? 'Modifier le client' : 'Nouveau client'" :subtitle="$editing ? $customer->name : 'Pour une clinique, vous ajouterez ensuite les personnes qui passent commande pour elle.'"
    :breadcrumbs="['Clients' => route('admin.customers.index'), $editing ? 'Modifier' : 'Nouveau']" />
  <x-form-errors />

  <form method="POST" action="{{ $editing ? route('admin.customers.update', $customer) : route('admin.customers.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <section class="card card-pad mb-3">
      <h2 class="form-section-title">Type de client</h2>
      <div class="btn-group" role="group" aria-label="Type de client">
        @foreach ($types as $type)
          <input type="radio" class="btn-check" name="type" id="type-{{ $type->value }}" value="{{ $type->value }}" @checked(old('type', $customer->type?->value) === $type->value)>
          <label class="btn btn-outline-primary" for="type-{{ $type->value }}"><i class="bi {{ $type->icon() }} me-1"></i>{{ $type->label() }}</label>
        @endforeach
      </div>
      @error('type')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </section>

    <section class="card card-pad mb-3">
      <h2 class="form-section-title">Coordonnées</h2>
      <p class="form-section-desc">Nom de l'établissement pour une clinique, nom complet pour un particulier.</p>
      <div class="row g-3">
        <div class="col-md-6"><x-input name="name" label="Nom" :value="$customer->name" required /></div>
        <div class="col-md-6"><x-input name="tax_number" label="N° contribuable / RCCM" :value="$customer->tax_number" /></div>
        <div class="col-md-6"><x-input name="email" type="email" label="E-mail" :value="$customer->email" /></div>
        <div class="col-md-6"><x-input name="phone" type="tel" label="Téléphone" :value="$customer->phone" /></div>
        <div class="col-md-8"><x-input name="address" label="Adresse de livraison" :value="$customer->address" /></div>
        <div class="col-md-4"><x-input name="city" label="Ville" :value="$customer->city" /></div>
        <div class="col-12"><x-textarea name="notes" label="Notes internes" :value="$customer->notes" /></div>
        <div class="col-12"><x-switch name="is_active" label="Compte actif (peut commander)" :checked="$customer->is_active" /></div>
      </div>
    </section>

    <div class="form-actions">
      <a href="{{ $editing ? route('admin.customers.show', $customer) : route('admin.customers.index') }}" class="btn btn-outline-secondary">Annuler</a>
      <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
    </div>
  </form>

  @if ($editing)
    <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" class="mt-3 text-end" data-confirm="Supprimer ce client ? S'il a déjà commandé, son compte sera simplement désactivé." data-confirm-class="btn-danger" data-confirm-label="Supprimer">
      @csrf @method('DELETE')
      <button type="submit" class="btn btn-link text-danger btn-sm"><i class="bi bi-trash me-1"></i>Supprimer ce client</button>
    </form>
  @endif
</x-layouts.app>
