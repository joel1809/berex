<x-layouts.app title="Réception de stock">
  <x-page-head title="Réception de stock" subtitle="Enregistrez un lot reçu d'un fournisseur : il devient disponible à la vente immédiatement." :breadcrumbs="['Inventaire', 'Réception']" />

  <x-form-errors />

  <form method="POST" action="{{ route('admin.stock.entries.store') }}">
    @csrf
    <section class="card card-pad mb-3">
      <h2 class="form-section-title">Arrivage</h2>
      <p class="form-section-desc">La commande fournisseur dont fait partie ce lot : elle regroupe les produits arrivés ensemble et passe aux archives quand tout est vendu. <a href="{{ route('admin.arrivals.create') }}">Nouvel arrivage</a></p>
      <div class="row g-3">
        <div class="col-md-8">
          <x-select name="arrival_id" label="Arrivage" :value="$selectedArrival?->id" placeholder="Hors arrivage"
            :options="$arrivals->mapWithKeys(fn ($arrival) => [$arrival->id => $arrival->label.' — arrivé le '.$arrival->received_at->format('d/m/Y')])" />
        </div>
      </div>
    </section>

    <section class="card card-pad mb-3">
      <h2 class="form-section-title">Produit reçu</h2>
      <p class="form-section-desc">Le produit doit exister au catalogue. <a href="{{ route('admin.products.create') }}">Créer un produit</a></p>
      <div class="row g-3">
        <div class="col-md-8">
          <x-select name="product_id" label="Produit" :value="$selectedProductId" required placeholder="Choisir un produit..."
            :options="$products->mapWithKeys(fn ($product) => [$product->id => $product->name.' — '.$product->reference.' ('.$product->unit.')'])" />
        </div>
        <div class="col-md-4">
          <x-select name="supplier_id" label="Fournisseur" :value="$selectedArrival?->supplier_id" :options="$suppliers->pluck('name', 'id')" placeholder="Non précisé (celui de l'arrivage)" />
          <div class="form-text"><a href="{{ route('admin.suppliers.create') }}">Ajouter un fournisseur</a></div>
        </div>
      </div>
    </section>

    <section class="card card-pad mb-3">
      <h2 class="form-section-title">Lot</h2>
      <p class="form-section-desc">Le numéro de lot et la date de péremption figurent sur l'emballage.</p>
      <div class="row g-3">
        <div class="col-md-4"><x-input name="lot_number" label="Numéro de lot" required /></div>
        <div class="col-md-4"><x-input name="quantity" type="number" min="1" label="Quantité reçue" required /></div>
        <div class="col-md-4"><x-input name="expires_at" type="date" label="Date de péremption" hint="Laisser vide si le produit ne périme pas." /></div>
        <div class="col-md-4"><x-input name="received_at" type="date" label="Date de réception" :value="($selectedArrival?->received_at ?? today())->toDateString()" required /></div>
        <div class="col-md-4"><x-input name="unit_cost" type="number" step="0.01" min="0" label="Coût d'achat unitaire ({{ config('berex.currency') }})" /></div>
        <div class="col-md-4"><x-input name="reason" label="Référence / bon de livraison" placeholder="BL-2026-0012" /></div>
      </div>
    </section>

    <div class="form-actions">
      <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">Annuler</a>
      <button type="submit" class="btn btn-primary"><i class="bi bi-box-arrow-in-down me-1"></i>Enregistrer la réception</button>
    </div>
  </form>
</x-layouts.app>
