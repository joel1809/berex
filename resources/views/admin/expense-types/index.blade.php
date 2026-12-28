<x-layouts.app title="Types de charges">
  <x-page-head title="Types de charges" :breadcrumbs="['Paramétrage', 'Types de charges']" />
  <x-form-errors />

  @php($categoryOptions = collect($categories)->mapWithKeys(fn ($category) => [$category->value => $category->label()]))
  <div class="row g-3">
    <div class="col-lg-4">
      <form method="POST" action="{{ route('admin.expense-types.store') }}" class="card card-pad">
        @csrf
        <h2 class="form-section-title">Nouveau type de charges</h2>
        <div class="mb-3"><x-input name="name" label="Intitulé" required /></div>
        <div class="mb-3">
          <x-select name="category" label="Nature comptable" :options="$categoryOptions" placeholder="Choisir..." required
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
                    <td class="text-end">{{ $expenseType->cash_entries_count + $expenseType->arrival_expenses_count }}@if ($expenseType->arrival_expenses_count > 0)<div class="cell-sub">dont {{ $expenseType->arrival_expenses_count }} sur arrivage</div>@endif</td>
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
                      <div class="modal fade text-start" id="expense-type-{{ $expenseType->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                          <form method="POST" action="{{ route('admin.expense-types.update', $expenseType) }}" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h2 class="modal-title h5">Modifier le type de charges</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
                            <div class="modal-body">
                              <div class="mb-3"><label class="form-label" for="expense-type-name-{{ $expenseType->id }}">Intitulé <span class="req">*</span></label><input class="form-control" id="expense-type-name-{{ $expenseType->id }}" name="name" value="{{ $expenseType->name }}" required maxlength="255"></div>
                              <div class="mb-3">
                                <label class="form-label" for="expense-type-category-{{ $expenseType->id }}">Nature comptable <span class="req">*</span></label>
                                <select class="form-select" id="expense-type-category-{{ $expenseType->id }}" name="category" required>
                                  @foreach ($categoryOptions as $value => $label)
                                    <option value="{{ $value }}" @selected($expenseType->category->value === $value)>{{ $label }}</option>
                                  @endforeach
                                </select>
                                @if ($expenseType->cash_entries_count > 0)<div class="form-text">S'applique aussi aux {{ $expenseType->cash_entries_count }} dépenses déjà saisies.</div>@endif
                              </div>
                              <div class="form-check form-switch">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="expense-type-active-{{ $expenseType->id }}" name="is_active" value="1" @checked($expenseType->is_active)>
                                <label class="form-check-label" for="expense-type-active-{{ $expenseType->id }}">Actif (proposé lors de la saisie des dépenses)</label>
                              </div>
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
