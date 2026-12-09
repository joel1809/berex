<x-layouts.app title="Mouvements de stock">
  <x-page-head title="Mouvements de stock" subtitle="Journal de toutes les entrées, sorties, retours et ajustements." :breadcrumbs="['Inventaire', 'Mouvements']">
    <a href="{{ route('admin.stock.entries.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-in-down me-1"></i>Réception</a>
  </x-page-head>

  <div class="card">
    <x-filter-bar :action="route('admin.stock.movements')" placeholder="Produit ou référence...">
      <select name="type" class="form-select form-select-sm w-auto" aria-label="Type de mouvement">
        <option value="">Tous les types</option>
        @foreach ($types as $type)
          <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
        @endforeach
      </select>
    </x-filter-bar>
    @include('admin.stock._movements-table', ['movements' => $movements])
  </div>
</x-layouts.app>
