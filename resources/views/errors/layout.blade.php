<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('code') | {{ config('berex.company.name') }}</title>
  @include('partials.head')
</head>
<body>
  <main class="err-wrap">
    <div class="err-card">
      <div class="err-code mb-2">@yield('code')</div>
      <h1 class="h3 mb-2">@yield('title')</h1>
      <p class="text-secondary mb-4">@yield('message')</p>
      <div class="d-flex flex-wrap justify-content-center gap-2">
        <a href="{{ url('/') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i>Accueil</a>
        <button type="button" class="btn btn-outline-secondary" data-history-back><i class="bi bi-arrow-left me-1"></i>Retour</button>
      </div>
    </div>
  </main>
  <script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
