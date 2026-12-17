@php
    $purchaseOpen = request()->routeIs('admin.arrivals.*', 'admin.stock.entries.*', 'admin.suppliers.*');
    $salesOpen = request()->routeIs('admin.orders.*', 'admin.payments.*');
    $treasuryOpen = request()->routeIs('admin.accounting.*');
    $productsOpen = request()->routeIs('admin.products.*', 'admin.categories.*', 'admin.stock.batches', 'admin.stock.movements');
    $settingsOpen = request()->routeIs('admin.users.*', 'admin.settings.*');
@endphp
<div class="nav-heading">Menu principal</div>
<a href="{{ route('admin.dashboard') }}" @class(['nav-link-item', 'active' => request()->routeIs('admin.dashboard')])>
  <i class="bi bi-grid-1x2"></i><span class="nav-label">Tableau de bord</span>
</a>

<a href="#menu-purchase" @class(['nav-link-item has-sub', 'collapsed' => ! $purchaseOpen]) data-bs-toggle="collapse" role="button" aria-expanded="{{ $purchaseOpen ? 'true' : 'false' }}" aria-controls="menu-purchase">
  <i class="bi bi-bag"></i><span class="nav-label">Achat</span><i class="bi bi-chevron-down nav-arrow"></i>
</a>
<div @class(['collapse sub-menu', 'show' => $purchaseOpen]) id="menu-purchase">
  <a href="{{ route('admin.arrivals.index') }}" @class(['sub-link', 'active' => request()->routeIs('admin.arrivals.*')])>Arrivages &amp; archives</a>
  <a href="{{ route('admin.stock.entries.create') }}" @class(['sub-link', 'active' => request()->routeIs('admin.stock.entries.*')])>Réception de stock</a>
  <a href="{{ route('admin.suppliers.index') }}" @class(['sub-link', 'active' => request()->routeIs('admin.suppliers.*')])>Fournisseurs</a>
</div>

<a href="#menu-sales" @class(['nav-link-item has-sub', 'collapsed' => ! $salesOpen]) data-bs-toggle="collapse" role="button" aria-expanded="{{ $salesOpen ? 'true' : 'false' }}" aria-controls="menu-sales">
  <i class="bi bi-cart3"></i><span class="nav-label">Vente</span>
  @if ($pendingOrdersCount > 0)<span class="nav-badge">{{ $pendingOrdersCount }}</span>@endif
  <i class="bi bi-chevron-down nav-arrow"></i>
</a>
<div @class(['collapse sub-menu', 'show' => $salesOpen]) id="menu-sales">
  <a href="{{ route('admin.orders.index') }}" @class(['sub-link', 'active' => request()->routeIs('admin.orders.*')])>Commandes</a>
  <a href="{{ route('admin.payments.index') }}" @class(['sub-link', 'active' => request()->routeIs('admin.payments.*')])>Paiements</a>
</div>

@if (auth()->user()->isAdmin())
  <a href="#menu-treasury" @class(['nav-link-item has-sub', 'collapsed' => ! $treasuryOpen]) data-bs-toggle="collapse" role="button" aria-expanded="{{ $treasuryOpen ? 'true' : 'false' }}" aria-controls="menu-treasury">
    <i class="bi bi-wallet2"></i><span class="nav-label">Trésorerie</span><i class="bi bi-chevron-down nav-arrow"></i>
  </a>
  <div @class(['collapse sub-menu', 'show' => $treasuryOpen]) id="menu-treasury">
    <a href="{{ route('admin.accounting.treasury') }}" @class(['sub-link', 'active' => request()->routeIs('admin.accounting.treasury')])>Soldes &amp; journal</a>
    <a href="{{ route('admin.accounting.entries.index') }}" @class(['sub-link', 'active' => request()->routeIs('admin.accounting.entries.*')])>Dépenses &amp; recettes</a>
    <a href="{{ route('admin.accounting.suppliers') }}" @class(['sub-link', 'active' => request()->routeIs('admin.accounting.suppliers')])>Dettes fournisseurs</a>
    <a href="{{ route('admin.accounting.income-statement') }}" @class(['sub-link', 'active' => request()->routeIs('admin.accounting.income-statement')])>Compte de résultat</a>
  </div>
@endif

<a href="{{ route('admin.customers.index') }}" @class(['nav-link-item', 'active' => request()->routeIs('admin.customers.*')])>
  <i class="bi bi-people"></i><span class="nav-label">Clients</span>
</a>

<a href="#menu-products" @class(['nav-link-item has-sub', 'collapsed' => ! $productsOpen]) data-bs-toggle="collapse" role="button" aria-expanded="{{ $productsOpen ? 'true' : 'false' }}" aria-controls="menu-products">
  <i class="bi bi-box-seam"></i><span class="nav-label">Gestion produits</span>
  @if ($stockAlertCount > 0)<span class="nav-badge">{{ $stockAlertCount }}</span>@endif
  <i class="bi bi-chevron-down nav-arrow"></i>
</a>
<div @class(['collapse sub-menu', 'show' => $productsOpen]) id="menu-products">
  <a href="{{ route('admin.products.index') }}" @class(['sub-link', 'active' => request()->routeIs('admin.products.*')])>Produits</a>
  <a href="{{ route('admin.categories.index') }}" @class(['sub-link', 'active' => request()->routeIs('admin.categories.*')])>Catégories</a>
  <a href="{{ route('admin.stock.batches') }}" @class(['sub-link', 'active' => request()->routeIs('admin.stock.batches')])>Lots &amp; péremptions</a>
  <a href="{{ route('admin.stock.movements') }}" @class(['sub-link', 'active' => request()->routeIs('admin.stock.movements')])>Mouvements</a>
</div>

@if (auth()->user()->isAdmin())
  <a href="#menu-settings" @class(['nav-link-item has-sub', 'collapsed' => ! $settingsOpen]) data-bs-toggle="collapse" role="button" aria-expanded="{{ $settingsOpen ? 'true' : 'false' }}" aria-controls="menu-settings">
    <i class="bi bi-sliders"></i><span class="nav-label">Paramétrage</span><i class="bi bi-chevron-down nav-arrow"></i>
  </a>
  <div @class(['collapse sub-menu', 'show' => $settingsOpen]) id="menu-settings">
    <a href="{{ route('admin.users.index') }}" @class(['sub-link', 'active' => request()->routeIs('admin.users.*')])>Personnel</a>
    <a href="{{ route('admin.settings.edit') }}" @class(['sub-link', 'active' => request()->routeIs('admin.settings.*')])>Réglages</a>
  </div>
@endif
