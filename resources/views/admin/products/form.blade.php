@php($editing = $product->exists)
<x-layouts.app :title="$editing ? 'Modifier '.$product->name : 'Nouveau produit'">
  <x-page-head :title="$editing ? 'Modifier le produit' : 'Nouveau produit'" :subtitle="$editing ? $product->reference.' · '.$product->name : 'Ajouter un consommable au catalogue. Le stock s\'alimente ensuite par les réceptions.'"
    :breadcrumbs="['Produits' => route('admin.products.index'), $editing ? 'Modifier' : 'Nouveau']" />

  <x-form-errors />

  <form method="POST" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <section class="card card-pad mb-3">
      <h2 class="form-section-title">Identification</h2>
      <p class="form-section-desc">Comment le produit apparaît dans le catalogue et sur les bons de commande.</p>
      <div class="row g-3">
        <div class="col-md-4"><x-input name="reference" label="Référence (SKU)" :value="$product->reference" required placeholder="GANT-NIT-M" /></div>
        <div class="col-md-8"><x-input name="name" label="Désignation" :value="$product->name" required placeholder="Gants d'examen nitrile, taille M (boîte de 100)" /></div>
        <div class="col-md-4">
          <x-select name="type" label="Type de produit" :value="$product->type" :options="collect(\App\Enums\ProductType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])" placeholder="Non précisé" hint="Sony (origine) ou compatible." />
        </div>
        <div class="col-md-4">
          <x-select name="category_id" label="Catégorie" :value="$product->category_id" :options="$categories->pluck('name', 'id')" placeholder="Sans catégorie" />
          <div class="form-text"><a href="{{ route('admin.categories.index') }}">Gérer les catégories</a></div>
        </div>
        <div class="col-md-4"><x-input name="unit" label="Unité de vente" :value="$product->unit" required placeholder="rouleau, carton, boîte..." /></div>
        <div class="col-12"><x-textarea name="description" label="Description" :value="$product->description" /></div>
      </div>
    </section>

    <section class="card card-pad mb-3">
      <h2 class="form-section-title">Prix et stock</h2>
      <p class="form-section-desc">Le prix est figé sur chaque commande au moment où elle est passée.</p>
      <div class="row g-3">
        <div class="col-md-4"><x-input name="unit_price" type="number" step="0.01" min="0" label="Prix unitaire ({{ config('berex.currency') }})" :value="$product->unit_price" required /></div>
        <div class="col-md-4"><x-input name="alert_threshold" type="number" min="0" label="Seuil d'alerte" :value="$product->alert_threshold" required hint="Un e-mail est envoyé au personnel quand le stock atteint ce seuil, puis en cas de rupture." /></div>
        <div class="col-md-4 d-flex align-items-center"><x-switch name="is_active" label="Produit actif (visible et commandable)" :checked="$product->is_active" /></div>
      </div>
    </section>

    <div class="form-actions">
      <a href="{{ $editing ? route('admin.products.show', $product) : route('admin.products.index') }}" class="btn btn-outline-secondary">Annuler</a>
      <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
    </div>
  </form>

  @if ($editing)
    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="mt-3 text-end" data-confirm="Supprimer ce produit ? S'il possède un historique de stock, il sera simplement désactivé." data-confirm-class="btn-danger" data-confirm-label="Supprimer">
      @csrf @method('DELETE')
      <button type="submit" class="btn btn-link text-danger btn-sm"><i class="bi bi-trash me-1"></i>Supprimer ce produit</button>
    </form>
  @endif
</x-layouts.app>
