@props(['title' => null])
@php($user = auth()->user())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $title ? $title.' | ' : '' }}{{ config('berex.company.name') }}</title>
  @include('partials.head')
</head>

<body data-search-url="{{ route('search') }}">

  <aside class="sidebar" id="sidebar" aria-label="Navigation principale">
    <a href="{{ route('home') }}" class="sidebar-brand">
      <img src="{{ asset('assets/images/berex-logo-white.png') }}" alt="{{ config('berex.company.name') }}" class="sidebar-brand-logo sidebar-brand-logo--white">
      <img src="{{ asset('assets/images/berex-logo.png') }}" alt="{{ config('berex.company.name') }}" class="sidebar-brand-logo sidebar-brand-logo--color">
    </a>

    <nav class="sidebar-nav" aria-label="Menu">
      @include('partials.nav')
    </nav>
  </aside>
  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <div class="app-main">
    <header class="app-header">
      <button class="icon-btn toggle-btn" id="sidebarToggle" type="button" aria-label="Afficher / masquer le menu">
        <i class="bi bi-list fs-4"></i>
      </button>

      <div class="header-search d-none d-md-block">
        <i class="bi bi-search search-icon"></i>
        <input type="text" class="form-control ps-5" id="headerSearch" placeholder="Rechercher produit, commande, client..." aria-label="Ouvrir la recherche" readonly>
        <kbd class="search-kbd">Ctrl K</kbd>
      </div>

      <div class="ms-auto d-flex align-items-center gap-1">
        <div class="dropdown me-1">
          <button class="btn btn-primary btn-sm d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-plus-lg"></i><span class="d-none d-sm-inline">Nouveau</span>
          </button>
          <div class="dropdown-menu dropdown-menu-end menu-rich">
            <div class="menu-label">Créer</div>
            <a class="dropdown-item menu-item" href="{{ route('admin.orders.create') }}">
              <span class="menu-icon mi-primary"><i class="bi bi-cart-plus"></i></span>
              <span class="menu-text"><span class="menu-title">Commande</span><span class="menu-sub">Saisir pour un client</span></span>
            </a>
            <a class="dropdown-item menu-item" href="{{ route('admin.stock.entries.create') }}">
              <span class="menu-icon mi-success"><i class="bi bi-box-arrow-in-down"></i></span>
              <span class="menu-text"><span class="menu-title">Réception de stock</span><span class="menu-sub">Entrer un nouveau lot</span></span>
            </a>
            <a class="dropdown-item menu-item" href="{{ route('admin.products.create') }}">
              <span class="menu-icon mi-info"><i class="bi bi-capsule"></i></span>
              <span class="menu-text"><span class="menu-title">Produit</span><span class="menu-sub">Ajouter au catalogue</span></span>
            </a>
            <a class="dropdown-item menu-item" href="{{ route('admin.customers.create') }}">
              <span class="menu-icon mi-violet"><i class="bi bi-hospital"></i></span>
              <span class="menu-text"><span class="menu-title">Client</span><span class="menu-sub">Centre de santé, médecin ou particulier</span></span>
            </a>
          </div>
        </div>

        <button class="icon-btn" id="themeToggle" type="button" aria-label="Mode sombre">
          <i class="bi bi-moon-stars" id="themeIcon"></i>
        </button>

        <button class="icon-btn d-none d-md-grid" id="fullscreenBtn" type="button" aria-label="Plein écran">
          <i class="bi bi-arrows-fullscreen"></i>
        </button>

        <div class="dropdown">
          <button class="icon-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Alertes">
            <i class="bi bi-bell"></i>
            <span class="notif-dot" id="notifDot" @if (empty($headerAlerts)) style="display:none" @endif></span>
          </button>
          <div class="dropdown-menu dropdown-menu-end notice-menu p-0">
            <div class="notice-head">
              <strong>Alertes</strong>
              <button class="btn btn-link btn-sm p-0" id="markAllRead" type="button">Marquer comme lues</button>
            </div>
            @forelse ($headerAlerts as $alert)
              <a href="{{ $alert['url'] }}" class="notice-item unread">
                <span class="thumb"><i class="bi {{ $alert['icon'] }}"></i></span>
                <div><div class="cell-main">{{ $alert['title'] }}</div><div class="cell-sub">{{ $alert['text'] }}</div></div>
              </a>
            @empty
              <div class="notice-item"><span class="thumb"><i class="bi bi-check2-circle"></i></span><div><div class="cell-main">Tout est en ordre</div><div class="cell-sub">Aucune alerte pour le moment.</div></div></div>
            @endforelse
          </div>
        </div>

        <button class="icon-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#customizer" aria-label="Personnaliser l'apparence">
          <i class="bi bi-palette"></i>
        </button>

        <div class="dropdown ms-1">
          <button class="profile-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Mon compte">
            <span class="avatar">{{ $user->initials }}</span>
            <span class="d-none d-lg-block text-start">
              <span class="cell-main d-block">{{ $user->name }}</span>
              <span class="cell-sub d-block">{{ $user->role->label() }}</span>
            </span>
            <i class="bi bi-chevron-down d-none d-lg-block small"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end profile-menu">
            <li class="px-3 py-2">
              <div class="cell-main">{{ $user->name }}</div>
              <div class="cell-sub">{{ $user->email }}</div>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Mon profil</a></li>
            <li><hr class="dropdown-divider"></li>
            <li>
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Se déconnecter</button>
              </form>
            </li>
          </ul>
        </div>
      </div>
    </header>

    <main class="app-content">
      {{ $slot }}
    </main>

    <footer class="app-footer">
      <span>&copy; {{ date('Y') }} {{ config('berex.company.name') }}</span>
      <span>Gestion de stock &middot; consommables médicaux</span>
    </footer>
  </div>

  @include('partials.customizer')
  @include('partials.shell-end')
  @stack('scripts')
</body>
</html>
