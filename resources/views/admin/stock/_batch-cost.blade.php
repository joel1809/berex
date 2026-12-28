{{-- Button and modal to correct the purchase cost of a lot already received. Needs $batch (with its product). --}}
<button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#cost-{{ $batch->id }}" title="Modifier le coût d'achat" aria-label="Modifier le coût d'achat"><i class="bi bi-pencil"></i></button>

<div class="modal fade text-start" id="cost-{{ $batch->id }}" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.stock.batches.cost', $batch) }}" class="modal-content">
      @csrf
      @method('PUT')
      <div class="modal-header"><h2 class="modal-title h5">Coût d'achat du lot {{ $batch->lot_number }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
      <div class="modal-body">
        <p class="text-secondary small">{{ $batch->product->name }} · {{ $batch->product->quantityLabel($batch->quantity_received) }} reçu(s). Le nouveau coût s'applique aussi aux ventes déjà faites sur ce lot. @if ($batch->arrival_id) Le paiement au fournisseur est ajusté automatiquement. @endif</p>
        <label class="form-label" for="unit-cost-{{ $batch->id }}">Coût d'achat unitaire ({{ config('berex.currency') }})</label>
        <input type="number" step="0.01" min="0" class="form-control" id="unit-cost-{{ $batch->id }}" name="unit_cost" value="{{ $batch->unit_cost }}">
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
    </form>
  </div>
</div>
