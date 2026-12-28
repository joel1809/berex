<x-layouts.app title="Réception de stock">
  <x-page-head title="Réception de stock" :breadcrumbs="['Achat', 'Réception']" />

  <x-form-errors />

  <form method="POST" action="{{ route('admin.stock.entries.store') }}">
    @csrf
    <section class="card card-pad mb-3">
      <h2 class="form-section-title">Arrivage</h2>
      <p class="form-section-desc"><a href="{{ route('admin.arrivals.create') }}">Nouvel arrivage</a></p>
      <div class="row g-3">
        <div class="col-md-8">
          <x-select name="arrival_id" label="Arrivage" :value="$selectedArrival?->id" placeholder="Hors arrivage"
            hint="Le coût d'achat est payé tout de suite depuis le compte de l'arrivage. Hors arrivage, aucun paiement n'est enregistré."
            :options="$arrivals->mapWithKeys(fn ($arrival) => [$arrival->id => $arrival->label.' — arrivé le '.$arrival->received_at->format('d/m/Y')])" />
        </div>
      </div>
    </section>

    <section class="card card-pad mb-3">
      <h2 class="form-section-title">Produit reçu</h2>
      <p class="form-section-desc"><a href="{{ route('admin.products.create') }}">Créer un produit</a></p>
      <div class="row g-3">
        <div class="col-md-8">
          <x-select name="product_id" label="Produit" :value="$selectedProductId" required placeholder="Choisir un produit..."
            :options="$products->mapWithKeys(fn ($product) => [$product->id => $product->name.' ('.$product->unit.')'])" />
        </div>
        <div class="col-md-4">
          <x-select name="supplier_id" label="Fournisseur" :value="$selectedArrival?->supplier_id" :options="$suppliers->pluck('name', 'id')" placeholder="Non précisé (celui de l'arrivage)" />
          <div class="form-text"><a href="{{ route('admin.suppliers.create') }}">Ajouter un fournisseur</a></div>
        </div>
      </div>
    </section>

    <section class="card card-pad mb-3">
      <h2 class="form-section-title">Lot</h2>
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
      <a href="{{ match (true) { $selectedArrival !== null => route('admin.arrivals.show', $selectedArrival), $selectedProductId !== null => route('admin.products.show', $selectedProductId), default => route('admin.stock.batches') } }}" class="btn btn-outline-secondary">Annuler</a>
      <button type="submit" class="btn btn-primary"><i class="bi bi-box-arrow-in-down me-1"></i>Enregistrer la réception</button>
    </div>
  </form>
</x-layouts.app>
