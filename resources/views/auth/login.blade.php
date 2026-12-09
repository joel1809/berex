<x-layouts.auth title="Connexion">
  <h1 class="h4 mb-1 text-center">Connexion</h1>
  <p class="text-secondary mb-4 text-center">Connectez-vous à l'espace de gestion.</p>

  @if ($errors->any())
    <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
  @endif

  <form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="mb-3">
      <label class="form-label" for="email">Adresse e-mail <span class="req">*</span></label>
      <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    </div>
    <div class="mb-3">
      <label class="form-label" for="password">Mot de passe <span class="req">*</span></label>
      <div class="pw-wrap">
        <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
        <button type="button" class="pw-toggle" data-toggle-password="#password" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
      </div>
    </div>
    <div class="form-check mb-3">
      <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
      <label class="form-check-label" for="remember">Rester connecté</label>
    </div>
    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right me-1"></i>Se connecter</button>
  </form>

  <p class="text-center text-secondary small mt-4 mb-0"><i class="bi bi-lock me-1"></i>Accès réservé au personnel. Un compte est créé par l'administrateur.</p>
</x-layouts.auth>
