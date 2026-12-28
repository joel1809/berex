<x-layouts.app title="Types de charges">
  <x-page-head title="Types de charges" :breadcrumbs="['Paramétrage', 'Types de charges']" />
  <x-form-errors />

  {{-- Record whose modification was just refused (0: none, or the creation form was sent). --}}
  @php($editedId = (int) old('editing'))
  @php($categoryOptions = collect($categories)->mapWithKeys(fn ($category) => [$category->value => $category->label()]))
  <div class="row g-3">
    <div class="col-lg-4">
      <form method="POST" action="{{ route('admin.expense-types.store') }}" class="card card-pad">
        @csrf
        <h2 class="form-section-title">Nouveau type de charges</h2>
        <div class="mb-3"><x-input name="name" label="Intitulé" :restore="$editedId === 0" required /></div>
        <div class="mb-3">
          <x-select name="category" label="Nature comptable" :options="$categoryOptions" placeholder="Choisir..." :restore="$editedId === 0" required
            hint="Un retrait de l'exploitant sort de la trésorerie sans compter dans le résultat." />
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Ajouter</button>
      </form>
    </div>
    <div class="col-lg-8">
      <div class="card">
        @if ($expenseTypes->isEmpty())
          <x-empty icon="bi-receipt" title="Aucun type de charges" />
        @else
          <div class="table-responsive">
            <table class="table data-table mb-0">
              <thead><tr><th>Type de charges</th><th>Nature comptable</th><th class="text-end">Dépenses</th><th class="text-end">Total</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
              <tbody>
                @foreach ($expenseTypes as $expenseType)
                  <tr>
                    <td><a href="{{ route('admin.accounting.entries.index', ['type' => 'depense', 'expense_type' => $expenseType->id]) }}" class="cell-main">{{ $expenseType->name }}</a></td>
                    <td>{{ $expenseType->category->label() }}@unless ($expenseType->category->affectsProfit())<div class="cell-sub">Hors résultat</div>@endunless</td>
                    <td class="text-end">{{ $expenseType->cash_entries_count + $expenseType->arrival_expenses_count }}@if ($expenseType->arrival_expenses_count + $expenseType->arrival_cash_entries_count > 0)<div class="cell-sub">dont {{ $expenseType->arrival_expenses_count + $expenseType->arrival_cash_entries_count }} sur arrivage</div>@endif</td>
                    <td class="text-end">@money(($expenseType->cash_entries_sum_amount ?? 0) + ($expenseType->arrival_expenses_sum_amount ?? 0))</td>
                    <td>@if ($expenseType->is_active)<x-status class="status-success" label="Actif" />@else<x-status class="status-muted" label="Désactivé" />@endif</td>
                    <td>
                      <div class="d-flex justify-content-end gap-1">
                        <button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#expense-type-{{ $expenseType->id }}" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil-square"></i></button>
                        @if ($expenseType->cash_entries_count + $expenseType->arrival_expenses_count === 0)
                          <form method="POST" action="{{ route('admin.expense-types.destroy', $expenseType) }}" data-confirm="Supprimer le type de charges « {{ $expenseType->name }} » ?" data-confirm-class="btn-danger" data-confirm-label="Supprimer">
                            @csrf @method('DELETE')
                            <button type="submit" class="icon-btn text-danger" title="Supprimer" aria-label="Supprimer"><i class="bi bi-trash3"></i></button>
                          </form>
                        @endif
                      </div>
                      <div class="modal fade text-start" id="expense-type-{{ $expenseType->id }}" tabindex="-1" aria-hidden="true" @if ($editedId === $expenseType->id) data-show-on-load @endif>
                        <div class="modal-dialog modal-dialog-centered">
                          <form method="POST" action="{{ route('admin.expense-types.update', $expenseType) }}" class="modal-content">
                            @csrf @method('PUT')
                            <input type="hidden" name="editing" value="{{ $expenseType->id }}">
                            <div class="modal-header"><h2 class="modal-title h5">Modifier le type de charges</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
                            <div class="modal-body">
                              <div class="mb-3"><x-input name="name" label="Intitulé" :id="'expense-type-name-'.$expenseType->id" :value="$expenseType->name" :restore="$editedId === $expenseType->id" required maxlength="255" /></div>
                              <div class="mb-3">
                                <x-select name="category" label="Nature comptable" :id="'expense-type-category-'.$expenseType->id" :options="$categoryOptions" :value="$expenseType->category" :restore="$editedId === $expenseType->id" required
                                  :hint="$expenseType->cash_entries_count > 0 ? 'S\'applique aussi aux '.$expenseType->cash_entries_count.' dépenses déjà saisies.' : null" />
                              </div>
                              <x-switch name="is_active" label="Actif (proposé lors de la saisie des dépenses)" :id="'expense-type-active-'.$expenseType->id" :checked="$expenseType->is_active" :restore="$editedId === $expenseType->id" />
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
