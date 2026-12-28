<x-layouts.app title="Bénéficiaires">
  <x-page-head title="Bénéficiaires" :breadcrumbs="['Paramétrage', 'Bénéficiaires']" />
  <x-form-errors />

  {{-- Record whose modification was just refused (0: none, or the creation form was sent). --}}
  @php($editedId = (int) old('editing'))

  <div class="row g-3">
    <div class="col-lg-4">
      <form method="POST" action="{{ route('admin.beneficiaries.store') }}" class="card card-pad">
        @csrf
        <h2 class="form-section-title">Nouveau bénéficiaire</h2>
        <div class="mb-3"><x-input name="name" label="Nom" :restore="$editedId === 0" required /></div>
        <div class="mb-3"><x-select name="type" label="Type" :options="\App\Enums\BeneficiaryType::options()" placeholder="Choisir..." :restore="$editedId === 0" required /></div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Ajouter</button>
      </form>
    </div>
    <div class="col-lg-8">
      <div class="card">
        @if ($beneficiaries->isEmpty())
          <x-empty icon="bi-person-vcard" title="Aucun bénéficiaire" />
        @else
          <div class="table-responsive">
            <table class="table data-table mb-0">
              <thead><tr><th>Bénéficiaire</th><th>Type</th><th class="text-end">Paiements</th><th class="text-end">Total payé</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
              <tbody>
                @foreach ($beneficiaries as $beneficiary)
                  <tr>
                    <td><a href="{{ route('admin.accounting.entries.index', ['type' => 'depense', 'beneficiary' => $beneficiary->id]) }}" class="cell-main">{{ $beneficiary->name }}</a></td>
                    <td><x-status :class="$beneficiary->type->badgeClass()" :label="$beneficiary->type->label()" /></td>
                    <td class="text-end">{{ $beneficiary->cash_entries_count }}</td>
                    <td class="text-end">@money($beneficiary->cash_entries_sum_amount ?? 0)</td>
                    <td>@if ($beneficiary->is_active)<x-status class="status-success" label="Actif" />@else<x-status class="status-muted" label="Désactivé" />@endif</td>
                    <td>
                      <div class="d-flex justify-content-end gap-1">
                        <button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#beneficiary-{{ $beneficiary->id }}" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil-square"></i></button>
                        @if ($beneficiary->cash_entries_count === 0)
                          <form method="POST" action="{{ route('admin.beneficiaries.destroy', $beneficiary) }}" data-confirm="Supprimer le bénéficiaire « {{ $beneficiary->name }} » ?" data-confirm-class="btn-danger" data-confirm-label="Supprimer">
                            @csrf @method('DELETE')
                            <button type="submit" class="icon-btn text-danger" title="Supprimer" aria-label="Supprimer"><i class="bi bi-trash3"></i></button>
                          </form>
                        @endif
                      </div>
                      <div class="modal fade text-start" id="beneficiary-{{ $beneficiary->id }}" tabindex="-1" aria-hidden="true" @if ($editedId === $beneficiary->id) data-show-on-load @endif>
                        <div class="modal-dialog modal-dialog-centered">
                          <form method="POST" action="{{ route('admin.beneficiaries.update', $beneficiary) }}" class="modal-content">
                            @csrf @method('PUT')
                            <input type="hidden" name="editing" value="{{ $beneficiary->id }}">
                            <div class="modal-header"><h2 class="modal-title h5">Modifier le bénéficiaire</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
                            <div class="modal-body">
                              <div class="mb-3"><x-input name="name" label="Nom" :id="'beneficiary-name-'.$beneficiary->id" :value="$beneficiary->name" :restore="$editedId === $beneficiary->id" required maxlength="255" /></div>
                              <div class="mb-3"><x-select name="type" label="Type" :id="'beneficiary-type-'.$beneficiary->id" :options="\App\Enums\BeneficiaryType::options()" :value="$beneficiary->type" :restore="$editedId === $beneficiary->id" required /></div>
                              <x-switch name="is_active" label="Actif (proposé lors de la saisie des dépenses)" :id="'beneficiary-active-'.$beneficiary->id" :checked="$beneficiary->is_active" :restore="$editedId === $beneficiary->id" />
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
                          </form>
                        </div>
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>
  </div>
</x-layouts.app>
