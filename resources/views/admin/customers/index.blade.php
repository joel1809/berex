<x-layouts.app title="Clients">
  <x-page-head title="Clients" :breadcrumbs="['Clients']">
    <a href="{{ route('admin.customers.create', ['type' => 'particulier']) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-person-plus me-1"></i>Particulier</a>
    <a href="{{ route('admin.customers.create', ['type' => 'medecin']) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-heart-pulse me-1"></i>Médecin</a>
    <a href="{{ route('admin.customers.create', ['type' => 'clinique']) }}" class="btn btn-primary btn-sm"><i class="bi bi-hospital me-1"></i>Centre de santé</a>
  </x-page-head>

  <div class="card">
    <x-filter-bar :action="route('admin.customers.index')" placeholder="Nom, e-mail, téléphone, ville...">
      <select name="type" class="form-select form-select-sm w-auto" aria-label="Type de client">
        <option value="">Tous les clients</option>
        @foreach ($types as $type)
          <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->pluralLabel() }}</option>
        @endforeach
      </select>
    </x-filter-bar>

    @if ($customers->isEmpty())
      <x-empty icon="bi-hospital" title="Aucun client" />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Client</th><th>Type</th><th>Contact</th><th class="text-end">Demandeurs</th><th class="text-end">Commandes</th><th class="text-end">Volume</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            @foreach ($customers as $customer)
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-3">
                    <span class="thumb"><i class="bi {{ $customer->type->icon() }}"></i></span>
                    <div><a href="{{ route('admin.customers.show', $customer) }}" class="cell-main d-block">{{ $customer->name }}</a><div class="cell-sub">{{ $customer->city ?? '—' }}</div></div>
                  </div>
                </td>
                <td><x-status :class="$customer->type->badgeClass()" :label="$customer->type->label()" /></td>
                <td><div>{{ $customer->phone ?? '—' }}</div><div class="cell-sub">{{ $customer->email }}</div></td>
                <td class="text-end">{{ $customer->contacts_count }}</td>
                <td class="text-end">{{ $customer->orders_count }}</td>
                <td class="text-end">@money($customer->orders_sum_total_amount ?? 0)</td>
                <td>@if ($customer->is_active)<x-status class="status-success" label="Actif" />@else<x-status class="status-muted" label="Désactivé" />@endif</td>
                <td>
                  <div class="d-flex justify-content-end gap-1">
                    <a class="icon-btn" href="{{ route('admin.customers.show', $customer) }}" title="Voir" aria-label="Voir"><i class="bi bi-eye"></i></a>
                    <a class="icon-btn" href="{{ route('admin.orders.create', ['customer' => $customer->id]) }}" title="Nouvelle commande" aria-label="Nouvelle commande"><i class="bi bi-cart-plus"></i></a>
                    <a class="icon-btn" href="{{ route('admin.customers.edit', $customer) }}" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil-square"></i></a>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <x-table-footer :paginator="$customers" />
    @endif
  </div>
</x-layouts.app>
