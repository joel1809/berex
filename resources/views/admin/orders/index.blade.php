<x-layouts.app title="Commandes">
  <x-page-head title="Commandes" subtitle="Commandes des cliniques et des particuliers, de la demande à la livraison." :breadcrumbs="['Commandes']">
    <a href="{{ route('admin.orders.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-cart-plus me-1"></i>Nouvelle commande</a>
  </x-page-head>

  <div class="pill-tabs mb-3" role="group" aria-label="Filtrer par statut">
    <a href="{{ route('admin.orders.index', request()->except(['status', 'page'])) }}" @class(['pill', 'active' => ! request('status')])>Toutes</a>
    @foreach ($statuses as $status)
      <a href="{{ route('admin.orders.index', [...request()->except(['status', 'page']), 'status' => $status->value]) }}" @class(['pill', 'active' => request('status') === $status->value])>{{ $status->label() }} ({{ $counts[$status->value] ?? 0 }})</a>
    @endforeach
  </div>

  <div class="card">
    <x-filter-bar :action="route('admin.orders.index')" placeholder="N° de commande ou client...">
      @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
      <select name="payment" class="form-select form-select-sm w-auto" aria-label="Paiement">
        <option value="">Tous les paiements</option>
        <option value="unpaid" @selected(request('payment') === 'unpaid')>Non soldées (clients débiteurs)</option>
      </select>
      @if (request('customer'))<input type="hidden" name="customer" value="{{ request('customer') }}">@endif
    </x-filter-bar>
    @include('admin.orders._table', ['orders' => $orders])
    <x-table-footer :paginator="$orders" />
  </div>
</x-layouts.app>
