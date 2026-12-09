{{-- Add ($contact null) or edit a person who orders on behalf of the customer. --}}
@php($modalId = $contact ? 'contact-'.$contact->id : 'contact-new')
<div class="modal fade text-start" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ $action }}" class="modal-content">
      @csrf
      @if ($contact) @method('PUT') @endif
      <div class="modal-header"><h2 class="modal-title h5">{{ $contact ? 'Modifier '.$contact->name : 'Nouveau demandeur' }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-12"><label class="form-label" for="{{ $modalId }}-name">Nom complet <span class="req">*</span></label><input class="form-control" id="{{ $modalId }}-name" name="name" value="{{ $contact?->name }}" required maxlength="255"></div>
          <div class="col-12"><label class="form-label" for="{{ $modalId }}-job">Fonction</label><input class="form-control" id="{{ $modalId }}-job" name="job_title" value="{{ $contact?->job_title }}" placeholder="Infirmier(e) major, pharmacien(ne), économe..." maxlength="120"></div>
          <div class="col-sm-6"><label class="form-label" for="{{ $modalId }}-phone">Téléphone</label><input type="tel" class="form-control" id="{{ $modalId }}-phone" name="phone" value="{{ $contact?->phone }}" maxlength="40"></div>
          <div class="col-sm-6"><label class="form-label" for="{{ $modalId }}-email">E-mail</label><input type="email" class="form-control" id="{{ $modalId }}-email" name="email" value="{{ $contact?->email }}"></div>
          @if ($contact)
            <div class="col-12">
              <div class="form-check form-switch">
                <input type="hidden" name="is_active" value="0">
                <input class="form-check-input" type="checkbox" role="switch" id="{{ $modalId }}-active" name="is_active" value="1" @checked($contact->is_active)>
                <label class="form-check-label" for="{{ $modalId }}-active">Actif (proposé lors de la saisie des commandes)</label>
              </div>
            </div>
          @endif
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
    </form>
  </div>
</div>
