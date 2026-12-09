<x-layouts.app title="Arrivages">
  <x-page-head title="Arrivages" subtitle="Commandes fournisseur reçues en stock. Un arrivage passe aux archives dès que tout ce qu'il contenait est vendu." :breadcrumbs="['Inventaire', 'Arrivages']">
    <a href="{{ route('admin.arrivals.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Nouvel arrivage</a>
  </x-page-head>

  <div class="pill-tabs mb-3" role="group" aria-label="En cours ou archivés">
    <a href="{{ route('admin.arrivals.index', request()->except(['vue', 'page'])) }}" @class(['pill', 'active' => ! $showArchive])>En cours ({{ $counts['open'] }})</a>
    <a href="{{ route('admin.arrivals.index', [...request()->except(['vue', 'page']), 'vue' => 'archives']) }}" @class(['pill', 'active' => $showArchive])>Archives ({{ $counts['archived'] }})</a>
  </div>

  <div class="card">
    @if ($years->count() > 1)
      <form method="GET" action="{{ route('admin.arrivals.index') }}" class="table-toolbar">
        @if ($showArchive)<input type="hidden" name="vue" value="archives">@endif
        <select name="annee" class="form-select form-select-sm w-auto" aria-label="Année" onchange="this.form.submit()">
          <option value="">Toutes les années</option>
          @foreach ($years as $year)
            <option value="{{ $year }}" @selected((int) request('annee') === $year)>{{ $year }}</option>
          @endforeach
        </select>
      </form>
    @endif

    @if ($arrivals->isEmpty())
      <x-empty icon="bi-truck" :title="$showArchive ? 'Aucun arrivage archivé' : 'Aucun arrivage en cours'"
        :text="$showArchive ? 'Les arrivages entièrement vendus apparaîtront ici.' : 'Créez un arrivage à chaque commande fournisseur reçue, puis ajoutez-y les produits.'">
        @unless ($showArchive)<a href="{{ route('admin.arrivals.create') }}" class="btn btn-primary btn-sm mt-2">Nouvel arrivage</a>@endunless
      </x-empty>
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead>
            <tr>
              <th>Arrivage</th>
              <th>Fournisseur</th>
              <th>Arrivé le</th>
              <th class="text-end">Reçu</th>
              <th class="text-end">Restant</th>
              <th>{{ $showArchive ? 'Épuisé le' : 'Écoulement' }}</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($arrivals as $arrival)
              @php
                  $received = (int) $arrival->batches_sum_quantity_received;
                  $remaining = (int) $arrival->batches_sum_quantity;
                  $soldPercent = $received > 0 ? (int) round(($received - $remaining) * 100 / $received) : 0;
              @endphp
              <tr>
                <td><a href="{{ route('admin.arrivals.show', $arrival) }}" class="cell-main d-block">{{ $arrival->label }}</a><div class="cell-sub">{{ $arrival->batches_count }} lot(s)</div></td>
                <td>{{ $arrival->supplier?->name ?? '—' }}</td>
                <td>{{ $arrival->received_at->format('d/m/Y') }}</td>
                <td class="text-end">{{ number_format($received, 0, ',', ' ') }}</td>
                <td class="text-end fw-semibold">{{ number_format($remaining, 0, ',', ' ') }}</td>
                <td>
                  @if ($showArchive)
                    {{ $arrival->closed_at->format('d/m/Y') }}
                  @elseif ($received === 0)
                    <span class="cell-sub">Aucun produit</span>
                  @else
                    <div class="progress" style="height: 6px; min-width: 90px;" role="progressbar" aria-valuenow="{{ $soldPercent }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: {{ $soldPercent }}%"></div></div>
                    <div class="cell-sub">{{ $soldPercent }} % vendu</div>
                  @endif
                </td>
                <td><div class="d-flex justify-content-end gap-1"><a class="icon-btn" href="{{ route('admin.arrivals.show', $arrival) }}" aria-label="Voir" title="Voir"><i class="bi bi-eye"></i></a></div></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <x-table-footer :paginator="$arrivals" />
    @endif
  </div>
</x-layouts.app>
