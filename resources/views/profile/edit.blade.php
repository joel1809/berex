<x-layouts.app title="Mon profil">
  <x-page-head title="Mon profil" :subtitle="$user->role->label()" :breadcrumbs="['Mon profil']" />
  <x-form-errors />
  <div class="row g-3">
    <div class="col-lg-7">
      <form method="POST" action="{{ route('profile.update') }}" class="card card-pad">
        @csrf @method('PUT')
        <h2 class="form-section-title">Informations personnelles</h2>
        <div class="row g-3">
          <div class="col-md-6"><x-input name="name" label="Nom complet" :value="$user->name" required /></div>
          <div class="col-md-6"><x-input name="email" type="email" label="E-mail" :value="$user->email" required /></div>
          <div class="col-md-6"><x-input name="phone" type="tel" label="Téléphone" :value="$user->phone" /></div>
        </div>
        <div class="mt-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Enregistrer</button></div>
      </form>
    </div>
    <div class="col-lg-5">
      <form method="POST" action="{{ route('profile.password') }}" class="card card-pad">
        @csrf @method('PUT')
        <h2 class="form-section-title">Mot de passe</h2>
        <div class="mb-3"><x-input name="current_password" type="password" label="Mot de passe actuel" required autocomplete="current-password" /></div>
        <div class="mb-3"><x-input name="password" type="password" label="Nouveau mot de passe" required autocomplete="new-password" hint="Au moins 8 caractères, avec des lettres et des chiffres." /></div>
        <div class="mb-3"><x-input name="password_confirmation" type="password" label="Confirmation" required autocomplete="new-password" /></div>
        <button type="submit" class="btn btn-outline-primary"><i class="bi bi-shield-lock me-1"></i>Changer le mot de passe</button>
      </form>
    </div>
  </div>
</x-layouts.app>
