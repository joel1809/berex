<div class="d-flex justify-content-end gap-1">
  <button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#adjust-{{ $batch->id }}" title="Ajuster (inventaire)" aria-label="Ajuster"><i class="bi bi-sliders"></i></button>
  <button type="button" class="icon-btn text-danger" data-bs-toggle="modal" data-bs-target="#writeoff-{{ $batch->id }}" title="Retirer du stock" aria-label="Retirer du stock"><i class="bi bi-trash3"></i></button>
</div>

<div class="modal fade text-start" id="adjust-{{ $batch->id }}" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.stock.batches.adjust', $batch) }}" class="modal-content">
      @csrf
      <div class="modal-header"><h2 class="modal-title h5">Ajuster le lot {{ $batch->lot_number }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
      <div class="modal-body">
        <p class="text-secondary small">{{ $batch->product->name }} · stock actuel du lot : <strong>{{ $batch->quantity }}</strong>. Saisissez la quantité réellement comptée.</p>
        <div class="mb-3">
          <label class="form-label" for="counted-{{ $batch->id }}">Quantité comptée <span class="req">*</span></label>
          <input type="number" min="0" class="form-control" id="counted-{{ $batch->id }}" name="counted_quantity" value="{{ $batch->quantity }}" required>
        </div>
        <div>
          <label class="form-label" for="reason-adj-{{ $batch->id }}">Motif <span class="req">*</span></label>
          <input type="text" class="form-control" id="reason-adj-{{ $batch->id }}" name="reason" placeholder="Inventaire mensuel, casse, erreur de saisie..." required maxlength="255">
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Ajuster</button></div>
    </form>
  </div>
</div>

<div class="modal fade text-start" id="writeoff-{{ $batch->id }}" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.stock.batches.write-off', $batch) }}" class="modal-content">
      @csrf
      <div class="modal-header"><h2 class="modal-title h5">Retirer le lot {{ $batch->lot_number }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
      <div class="modal-body">
        <p class="text-secondary small">Les <strong>{{ $batch->quantity }}</strong> unité(s) restantes de ce lot seront sorties du stock (destruction, péremption, rappel de lot...).</p>
        <label class="form-label" for="reason-wo-{{ $batch->id }}">Motif <span class="req">*</span></label>
        <input type="text" class="form-control" id="reason-wo-{{ $batch->id }}" name="reason" value="{{ $batch->isExpired() ? 'Lot périmé' : '' }}" required maxlength="255">
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-danger">Retirer du stock</button></div>
    </form>
  </div>
</div>
