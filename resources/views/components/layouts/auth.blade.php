@props(['title'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }} | {{ config('berex.company.name') }}</title>
  @include('partials.head')
</head>
<body>
  <main class="auth-main min-vh-100">
    <div class="auth-card">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-sm-5">
          <div class="text-center mb-4">
            <img src="{{ asset('assets/images/berex-logo.png') }}" alt="{{ config('berex.company.name') }}" class="img-fluid" style="height: 100px; object-fit: contain;">
          </div>
          {{ $slot }}
        </div>
      </div>
      <p class="text-center text-secondary small mt-4 mb-0">&copy; {{ date('Y') }} {{ config('berex.company.name') }}</p>
    </div>
  </main>
  <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
