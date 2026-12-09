<x-layouts.app title="Lots et péremptions">
  <x-page-head title="Lots et péremptions" subtitle="Chaque réception crée un lot. Les commandes puisent d'abord dans les lots qui expirent le plus tôt." :breadcrumbs="['Inventaire', 'Lots']">
    <a href="{{ route('admin.stock.entries.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-in-down me-1"></i>Réception</a>
  </x-page-head>
  <x-form-errors />

  <section class="row g-3 mb-4">
    <x-kpi icon="bi-boxes" label="Lots en stock" :value="$stats['batches']" :href="route('admin.stock.batches')" />
    <x-kpi icon="bi-calendar-x" label="Lots périmés" :value="$stats['expired']" meta="À retirer du stock" :href="route('admin.stock.batches', ['expiry' => 'expired'])" />
    <x-kpi icon="bi-hourglass-split" label="Expirent bientôt" :value="$stats['soon']" :meta="'Dans les '.\App\Models\StockBatch::EXPIRY_WARNING_DAYS.' jours'" :href="route('admin.stock.batches', ['expiry' => 'soon'])" />
    <x-kpi icon="bi-currency-exchange" label="Valeur du stock" :value="\App\Support\Money::format($stats['value'])" meta="Au coût d'achat renseigné" />
  </section>

  <div class="card">
    <x-filter-bar :action="route('admin.stock.batches')" placeholder="N° de lot, produit...">
      <select name="expiry" class="form-select form-select-sm w-auto" aria-label="Péremption">
        <option value="">Toutes les dates</option>
        <option value="expired" @selected(request('expiry') === 'expired')>Périmés</option>
        <option value="soon" @selected(request('expiry') === 'soon')>Expirent dans {{ \App\Models\StockBatch::EXPIRY_WARNING_DAYS }} jours</option>
      </select>
    </x-filter-bar>

    @if ($batches->isEmpty())
      <x-empty icon="bi-boxes" title="Aucun lot" text="Aucun lot en stock ne correspond à ces critères." />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Produit</th><th>Lot</th><th>Fournisseur</th><th>Péremption</th><th class="text-end">Restant</th><th class="text-end">Coût unit.</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            @foreach ($batches as $batch)
              <tr>
                <td><a href="{{ route('admin.products.show', $batch->product) }}" class="cell-main d-block">{{ $batch->product->name }}</a><div class="cell-sub">{{ $batch->product->reference }}</div></td>
                <td class="cell-main">{{ $batch->lot_number }}<div class="cell-sub fw-normal">Reçu le {{ $batch->received_at->format('d/m/Y') }}</div>@if ($batch->arrival)<div class="cell-sub fw-normal"><a href="{{ route('admin.arrivals.show', $batch->arrival) }}"><i class="bi bi-truck me-1"></i>{{ $batch->arrival->label }}</a></div>@endif</td>
                <td>{{ $batch->supplier?->name ?? '—' }}</td>
                <td>
                  @if ($batch->expires_at)<div>{{ $batch->expires_at->format('d/m/Y') }} <span class="cell-sub">({{ $batch->expires_at->diffForHumans() }})</span></div>@endif
                  <x-status :class="$batch->expiryBadgeClass()" :label="$batch->expiryLabel()" />
                </td>
                <td class="text-end fw-semibold">{{ $batch->quantity }} <span class="cell-sub fw-normal">/ {{ $batch->quantity_received }}</span></td>
                <td class="text-end">{{ $batch->unit_cost !== null ? \App\Support\Money::format($batch->unit_cost) : '—' }}</td>
                <td class="text-end">@include('admin.stock._batch-actions', ['batch' => $batch])</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <x-table-footer :paginator="$batches" />
    @endif
  </div>
</x-layouts.app>
