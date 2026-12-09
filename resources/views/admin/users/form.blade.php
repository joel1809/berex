@php($editing = $user->exists)
<x-layouts.app :title="$editing ? 'Modifier '.$user->name : 'Nouveau compte'">
  <x-page-head :title="$editing ? 'Modifier le compte' : 'Nouveau membre du personnel'" :breadcrumbs="['Personnel' => route('admin.users.index'), $editing ? 'Modifier' : 'Nouveau']" />
  <x-form-errors />
  <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif
    <section class="card card-pad mb-3">
      <div class="row g-3">
        <div class="col-md-6"><x-input name="name" label="Nom complet" :value="$user->name" required /></div>
        <div class="col-md-6"><x-input name="email" type="email" label="E-mail" :value="$user->email" required /></div>
        <div class="col-md-6"><x-input name="phone" type="tel" label="Téléphone" :value="$user->phone" /></div>
        <div class="col-md-6">
          <x-select name="role" label="Rôle" :value="$user->role" required :options="[\App\Enums\UserRole::Manager->value => \App\Enums\UserRole::Manager->label(), \App\Enums\UserRole::Admin->value => \App\Enums\UserRole::Admin->label()]"
            hint="Le gestionnaire gère stock, clients et commandes ; l'administrateur gère aussi le personnel." />
        </div>
        <div class="col-md-6"><x-input name="password" type="password" label="Mot de passe" :required="! $editing" autocomplete="new-password" :hint="$editing ? 'Laisser vide pour ne pas le changer.' : 'Au moins 8 caractères.'" /></div>
        <div class="col-md-6 d-flex align-items-center"><x-switch name="is_active" label="Compte actif" :checked="$user->is_active" /></div>
      </div>
    </section>
    <div class="form-actions">
      <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Annuler</a>
      <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
    </div>
  </form>
</x-layouts.app>
