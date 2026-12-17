<x-layouts.app title="Réglages">
  <x-page-head title="Réglages" :breadcrumbs="['Paramétrage', 'Réglages']" />

  <x-form-errors />

  <form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf
    @method('PUT')

    <section class="card card-pad mb-3">
      <h2 class="form-section-title">Alertes de stock</h2>
      <div class="row g-3">
        <div class="col-md-4">
          <x-input name="roll_alert_threshold" type="number" min="0" label="Seuil d'alerte des rouleaux" :value="$rollAlertThreshold" required
            :hint="'Appliqué à tous les produits vendus au rouleau ('.$rollProductsCount.' produit(s)). Le seuil reste modifiable produit par produit.'" />
        </div>
      </div>
    </section>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
    </div>
  </form>
</x-layouts.app>
