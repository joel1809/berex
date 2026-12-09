<x-layouts.app title="Fournisseurs">
  <x-page-head title="Fournisseurs" subtitle="Laboratoires et grossistes qui vous livrent." :breadcrumbs="['Inventaire', 'Fournisseurs']">
    <a href="{{ route('admin.suppliers.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Nouveau fournisseur</a>
  </x-page-head>

  <div class="card">
    <x-filter-bar :action="route('admin.suppliers.index')" placeholder="Nom ou contact..." />
    @if ($suppliers->isEmpty())
      <x-empty icon="bi-truck" title="Aucun fournisseur" />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Fournisseur</th><th>Contact</th><th>Téléphone</th><th class="text-end">Lots reçus</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            @foreach ($suppliers as $supplier)
              <tr>
                <td><div class="cell-main">{{ $supplier->name }}</div><div class="cell-sub">{{ $supplier->address }}</div></td>
                <td><div>{{ $supplier->contact_name ?? '—' }}</div><div class="cell-sub">{{ $supplier->email }}</div></td>
                <td>{{ $supplier->phone ?? '—' }}</td>
                <td class="text-end">{{ $supplier->batches_count }}</td>
                <td>
                  <div class="d-flex justify-content-end gap-1">
                    <a class="icon-btn" href="{{ route('admin.suppliers.edit', $supplier) }}" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil-square"></i></a>
                    <form method="POST" action="{{ route('admin.suppliers.destroy', $supplier) }}" data-confirm="Supprimer le fournisseur « {{ $supplier->name }} » ? Les lots déjà reçus sont conservés." data-confirm-class="btn-danger" data-confirm-label="Supprimer">
                      @csrf @method('DELETE')
                      <button type="submit" class="icon-btn text-danger" title="Supprimer" aria-label="Supprimer"><i class="bi bi-trash3"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <x-table-footer :paginator="$suppliers" />
    @endif
  </div>
</x-layouts.app>
