@php
    $stockOpen = request()->routeIs('admin.stock.*', 'admin.suppliers.*', 'admin.arrivals.*');
    $catalogOpen = request()->routeIs('admin.products.*', 'admin.categories.*');
@endphp
<div class="nav-heading">Principal</div>
<a href="{{ route('admin.dashboard') }}" @class(['nav-link-item', 'active' => request()->routeIs('admin.dashboard')])>
  <i class="bi bi-grid-1x2"></i><span class="nav-label">Tableau de bord</span>
</a>

<div class="nav-heading">Stock</div>
<a href="#menu-catalog" @class(['nav-link-item has-sub', 'collapsed' => ! $catalogOpen]) data-bs-toggle="collapse" role="button" aria-expanded="{{ $catalogOpen ? 'true' : 'false' }}" aria-controls="menu-catalog">
  <i class="bi bi-capsule"></i><span class="nav-label">Catalogue</span><i class="bi bi-chevron-down nav-arrow"></i>
</a>
<div @class(['collapse sub-menu', 'show' => $catalogOpen]) id="menu-catalog">
  <a href="{{ route('admin.products.index') }}" @class(['sub-link', 'active' => request()->routeIs('admin.products.*')])>Produits</a>
  <a href="{{ route('admin.categories.index') }}" @class(['sub-link', 'active' => request()->routeIs('admin.categories.*')])>Catégories</a>
</div>

<a href="#menu-stock" @class(['nav-link-item has-sub', 'collapsed' => ! $stockOpen]) data-bs-toggle="collapse" role="button" aria-expanded="{{ $stockOpen ? 'true' : 'false' }}" aria-controls="menu-stock">
  <i class="bi bi-box-seam"></i><span class="nav-label">Inventaire</span>
  @if ($stockAlertCount > 0)<span class="nav-badge">{{ $stockAlertCount }}</span>@endif
  <i class="bi bi-chevron-down nav-arrow"></i>
</a>
<div @class(['collapse sub-menu', 'show' => $stockOpen]) id="menu-stock">
  <a href="{{ route('admin.arrivals.index') }}" @class(['sub-link', 'active' => request()->routeIs('admin.arrivals.*')])>Arrivages &amp; archives</a>
  <a href="{{ route('admin.stock.entries.create') }}" @class(['sub-link', 'active' => request()->routeIs('admin.stock.entries.*')])>Réception de stock</a>
  <a href="{{ route('admin.stock.batches') }}" @class(['sub-link', 'active' => request()->routeIs('admin.stock.batches')])>Lots &amp; péremptions</a>
  <a href="{{ route('admin.stock.movements') }}" @class(['sub-link', 'active' => request()->routeIs('admin.stock.movements')])>Mouvements</a>
  <a href="{{ route('admin.suppliers.index') }}" @class(['sub-link', 'active' => request()->routeIs('admin.suppliers.*')])>Fournisseurs</a>
</div>

<div class="nav-heading">Ventes</div>
<a href="{{ route('admin.orders.index') }}" @class(['nav-link-item', 'active' => request()->routeIs('admin.orders.*')])>
  <i class="bi bi-cart3"></i><span class="nav-label">Commandes</span>
  @if ($pendingOrdersCount > 0)<span class="nav-badge">{{ $pendingOrdersCount }}</span>@endif
</a>
<a href="{{ route('admin.payments.index') }}" @class(['nav-link-item', 'active' => request()->routeIs('admin.payments.*')])>
  <i class="bi bi-cash-coin"></i><span class="nav-label">Paiements</span>
</a>
<a href="{{ route('admin.customers.index') }}" @class(['nav-link-item', 'active' => request()->routeIs('admin.customers.*')])>
  <i class="bi bi-hospital"></i><span class="nav-label">Clients</span>
</a>

@if (auth()->user()->isAdmin())
  <div class="nav-heading">Comptabilité</div>
  <a href="{{ route('admin.accounting.treasury') }}" @class(['nav-link-item', 'active' => request()->routeIs('admin.accounting.treasury')])>
    <i class="bi bi-wallet2"></i><span class="nav-label">Trésorerie</span>
  </a>
  <a href="{{ route('admin.accounting.entries.index') }}" @class(['nav-link-item', 'active' => request()->routeIs('admin.accounting.entries.*')])>
    <i class="bi bi-receipt"></i><span class="nav-label">Dépenses &amp; recettes</span>
  </a>
  <a href="{{ route('admin.accounting.suppliers') }}" @class(['nav-link-item', 'active' => request()->routeIs('admin.accounting.suppliers')])>
    <i class="bi bi-truck"></i><span class="nav-label">Dettes fournisseurs</span>
  </a>
  <a href="{{ route('admin.accounting.income-statement') }}" @class(['nav-link-item', 'active' => request()->routeIs('admin.accounting.income-statement')])>
    <i class="bi bi-bar-chart-line"></i><span class="nav-label">Compte de résultat</span>
  </a>

  <div class="nav-heading">Administration</div>
  <a href="{{ route('admin.users.index') }}" @class(['nav-link-item', 'active' => request()->routeIs('admin.users.*')])>
    <i class="bi bi-person-gear"></i><span class="nav-label">Personnel</span>
  </a>
  <a href="{{ route('admin.settings.edit') }}" @class(['nav-link-item', 'active' => request()->routeIs('admin.settings.*')])>
    <i class="bi bi-sliders"></i><span class="nav-label">Réglages</span>
  </a>
@endif
