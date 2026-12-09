<x-layouts.app title="Personnel">
  <x-page-head title="Personnel" subtitle="Comptes de l'équipe interne : administrateurs et gestionnaires de stock." :breadcrumbs="['Administration', 'Personnel']">
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i>Nouveau compte</a>
  </x-page-head>

  <div class="card">
    <div class="table-responsive">
      <table class="table data-table mb-0">
        <thead><tr><th>Nom</th><th>Rôle</th><th>Téléphone</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          @foreach ($users as $staff)
            <tr>
              <td><div class="d-flex align-items-center gap-2"><span class="avatar sm">{{ $staff->initials }}</span><div><div class="cell-main">{{ $staff->name }} @if ($staff->is(auth()->user()))<span class="cell-sub">(vous)</span>@endif</div><div class="cell-sub">{{ $staff->email }}</div></div></div></td>
              <td><x-status :class="$staff->isAdmin() ? 'status-violet' : 'status-info'" :label="$staff->role->label()" /></td>
              <td>{{ $staff->phone ?? '—' }}</td>
              <td>@if ($staff->is_active)<x-status class="status-success" label="Actif" />@else<x-status class="status-muted" label="Suspendu" />@endif</td>
              <td>
                <div class="d-flex justify-content-end gap-1">
                  <a class="icon-btn" href="{{ route('admin.users.edit', $staff) }}" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil-square"></i></a>
                  @unless ($staff->is(auth()->user()))
                    <form method="POST" action="{{ route('admin.users.destroy', $staff) }}" data-confirm="Supprimer le compte de {{ $staff->name }} ?" data-confirm-class="btn-danger" data-confirm-label="Supprimer">
                      @csrf @method('DELETE')
                      <button type="submit" class="icon-btn text-danger" title="Supprimer" aria-label="Supprimer"><i class="bi bi-trash3"></i></button>
                    </form>
                  @endunless
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</x-layouts.app>
