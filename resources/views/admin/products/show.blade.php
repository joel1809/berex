<x-layouts.app :title="$product->name">
  <x-page-head :title="$product->name" :subtitle="($product->type?->label() ?? 'Type non précisé').' · '.($product->category?->name ?? 'Sans catégorie')" :breadcrumbs="['Produits' => route('admin.products.index'), $product->name]">
    <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil-square me-1"></i>Modifier</a>
    <a href="{{ route('admin.stock.entries.create', ['product' => $product->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-in-down me-1"></i>Réception</a>
  </x-page-head>
  <x-form-errors />

  <section class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><div class="card kpi-card"><p class="kpi-label mt-0">Stock total</p><p class="kpi-value">{{ number_format($product->stock_quantity, 0, ',', ' ') }}</p><p class="kpi-meta">{{ $product->unitFor($product->stock_quantity) }}@if ($product->expiredQuantity() > 0) (dont {{ number_format($product->expiredQuantity(), 0, ',', ' ') }} périmé(s))@endif · <x-status :class="$product->stockBadgeClass()" :label="$product->stockLabel()" /></p></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card"><p class="kpi-label mt-0">Seuil d'alerte</p><p class="kpi-value">{{ $product->alert_threshold }}</p><p class="kpi-meta">{{ $product->unitFor($product->alert_threshold) }}</p></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card"><p class="kpi-label mt-0">Prix de vente</p><p class="kpi-value">@money($product->unit_price)</p><p class="kpi-meta">par {{ $product->unit }}</p></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card"><p class="kpi-label mt-0">Lots en stock</p><p class="kpi-value">{{ $batches->count() }}</p><p class="kpi-meta">{{ $product->is_active ? 'Produit actif' : 'Produit désactivé' }}</p></div></div>
  </section>

  @if ($product->description)
    <section class="card card-pad mb-3"><h2 class="h6">Description</h2><p class="mb-0 text-secondary">{{ $product->description }}</p></section>
  @endif

  <section class="card mb-3">
    <div class="card-pad pb-0"><div class="card-title-row"><h2>Lots en stock</h2><span class="cell-sub">Ordre de sortie : premier périmé, premier sorti</span></div></div>
    @if ($batches->isEmpty())
      <x-empty icon="bi-box" title="Aucun lot en stock" />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Lot</th><th>Fournisseur</th><th>Réception</th><th>Péremption</th><th class="text-end">Reçu</th><th class="text-end">Restant</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            @foreach ($batches as $batch)
              <tr>
                <td class="cell-main">{{ $batch->lot_number }}@if ($batch->arrival)<div class="cell-sub fw-normal"><a href="{{ route('admin.arrivals.show', $batch->arrival) }}"><i class="bi bi-truck me-1"></i>{{ $batch->arrival->label }}</a></div>@endif</td>
                <td>{{ $batch->supplier?->name ?? '—' }}</td>
                <td>{{ $batch->received_at->format('d/m/Y') }}</td>
                <td>
                  @if ($batch->expires_at)<div>{{ $batch->expires_at->format('d/m/Y') }}</div>@endif
                  <x-status :class="$batch->expiryBadgeClass()" :label="$batch->expiryLabel()" />
                </td>
                <td class="text-end">{{ $batch->quantity_received }}</td>
                <td class="text-end fw-semibold">{{ $batch->quantity }}</td>
                <td class="text-end">@include('admin.stock._batch-actions', ['batch' => $batch])</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  <section class="card">
    <div class="card-pad pb-0"><div class="card-title-row"><h2>Historique des mouvements</h2></div></div>
    @include('admin.stock._movements-table', ['movements' => $movements, 'showProduct' => false])
  </section>
</x-layouts.app>
