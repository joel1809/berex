<x-layouts.app title="Produits">
  <x-page-head title="Produits" subtitle="Catalogue des consommables médicaux et état du stock." :breadcrumbs="['Catalogue', 'Produits']">
    <a href="{{ route('admin.stock.entries.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-box-arrow-in-down me-1"></i>Réception</a>
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Nouveau produit</a>
  </x-page-head>

  <section class="row g-3 mb-4" aria-label="Chiffres clés">
    <x-kpi icon="bi-capsule" label="Produits" :value="$stats['total']" meta="Au catalogue" :href="route('admin.products.index')" />
    <x-kpi icon="bi-exclamation-triangle" label="Stock faible" :value="$stats['low']" meta="Sous le seuil d'alerte" :href="route('admin.products.index', ['stock' => 'low'])" />
    <x-kpi icon="bi-x-octagon" label="En rupture" :value="$stats['out']" meta="Stock à zéro" :href="route('admin.products.index', ['stock' => 'out'])" />
    <x-kpi icon="bi-eye-slash" label="Désactivés" :value="$stats['inactive']" meta="Non visibles des clients" :href="route('admin.products.index', ['status' => 'inactive'])" />
  </section>

  <div class="card">
    <x-filter-bar :action="route('admin.products.index')" placeholder="Nom ou référence...">
      <select name="category" class="form-select form-select-sm w-auto" aria-label="Catégorie">
        <option value="">Toutes catégories</option>
        @foreach ($categories as $category)
          <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
        @endforeach
      </select>
      <select name="type" class="form-select form-select-sm w-auto" aria-label="Type de produit">
        <option value="">Sony et compatibles</option>
        @foreach (\App\Enums\ProductType::cases() as $type)
          <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
        @endforeach
      </select>
      <select name="stock" class="form-select form-select-sm w-auto" aria-label="Niveau de stock">
        <option value="">Tous niveaux de stock</option>
        <option value="low" @selected(request('stock') === 'low')>Stock faible</option>
        <option value="out" @selected(request('stock') === 'out')>Rupture</option>
      </select>
      <select name="status" class="form-select form-select-sm w-auto" aria-label="Statut">
        <option value="">Actifs et inactifs</option>
        <option value="active" @selected(request('status') === 'active')>Actifs</option>
        <option value="inactive" @selected(request('status') === 'inactive')>Désactivés</option>
      </select>
    </x-filter-bar>

    @if ($products->isEmpty())
      <x-empty icon="bi-capsule" title="Aucun produit" text="Ajoutez votre premier consommable ou modifiez les filtres.">
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm mt-2">Nouveau produit</a>
      </x-empty>
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Produit</th><th>Catégorie</th><th class="text-end">Prix unitaire</th><th class="text-end">Stock</th><th>Niveau</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            @foreach ($products as $product)
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-3">
                    <span class="thumb"><i class="bi bi-capsule"></i></span>
                    <div><a href="{{ route('admin.products.show', $product) }}" class="cell-main d-block">{{ $product->name }}</a><div class="cell-sub">{{ $product->reference }}@if ($product->type) · <x-status :class="$product->type->badgeClass()" :label="$product->type->label()" />@endif</div></div>
                  </div>
                </td>
                <td>{{ $product->category?->name ?? '—' }}</td>
                <td class="text-end">@money($product->unit_price) <span class="cell-sub">/ {{ $product->unit }}</span></td>
                <td class="text-end fw-semibold">{{ number_format($product->stock_quantity, 0, ',', ' ') }} <span class="cell-sub fw-normal">(seuil {{ $product->alert_threshold }})</span></td>
                <td><x-status :class="$product->stockBadgeClass()" :label="$product->stockLabel()" /></td>
                <td>@if ($product->is_active)<x-status class="status-success" label="Actif" />@else<x-status class="status-muted" label="Désactivé" />@endif</td>
                <td>
                  <div class="d-flex justify-content-end gap-1">
                    <a class="icon-btn" href="{{ route('admin.products.show', $product) }}" title="Voir" aria-label="Voir"><i class="bi bi-eye"></i></a>
                    <a class="icon-btn" href="{{ route('admin.stock.entries.create', ['product' => $product->id]) }}" title="Réception" aria-label="Réception"><i class="bi bi-box-arrow-in-down"></i></a>
                    <a class="icon-btn" href="{{ route('admin.products.edit', $product) }}" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil-square"></i></a>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <x-table-footer :paginator="$products" />
    @endif
  </div>
</x-layouts.app>
