@php
    $editing = $entry->exists;
    $noun = $isIncome ? 'recette' : 'dépense';
    $title = $editing ? 'Modifier la '.$noun : 'Nouvelle '.$noun;
    $listUrl = route('admin.accounting.entries.index', ['type' => $isIncome ? 'recette' : 'depense']);
@endphp
<x-layouts.app :title="$title">
  <x-page-head :title="$title"
    :breadcrumbs="['Trésorerie', ($isIncome ? 'Entrées de caisse' : 'Mes dépenses') => $listUrl, $editing ? 'Modifier' : 'Nouvelle']" />

  <x-form-errors />

  <form method="POST" action="{{ $editing ? route('admin.accounting.entries.update', $entry) : route('admin.accounting.entries.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif
    <input type="hidden" name="kind" value="{{ $isIncome ? 'recette' : 'depense' }}">

    <section class="card card-pad mb-3">
      <div class="row g-3">
        @if ($isIncome)
          <div class="col-md-6">
            <x-select name="category" label="Catégorie" :value="$entry->category" :options="collect(\App\Enums\CashEntryCategory::incomes())->mapWithKeys(fn ($category) => [$category->value => $category->label()])" placeholder="Choisir..." required />
          </div>
        @else
          <div class="col-md-6">
            <x-select name="expense_type_id" label="Type de charges" :value="$entry->expense_type_id" :options="$expenseTypes->pluck('name', 'id')" placeholder="Choisir..." required />
            <a href="{{ route('admin.expense-types.index') }}" class="small">Gérer les types de charges</a>
          </div>
          <div class="col-md-6">
            <x-select name="beneficiary_id" label="Bénéficiaire" :value="$entry->beneficiary_id" :options="$beneficiaries->pluck('name', 'id')" placeholder="Aucun" />
            <a href="{{ route('admin.beneficiaries.index') }}" class="small">Gérer les bénéficiaires</a>
          </div>
          <div class="col-md-6">
            <x-select name="arrival_id" label="Arrivage" :value="$entry->arrival_id" placeholder="Aucun arrivage"
              hint="La dépense s'ajoute alors aux charges de cet arrivage et compte dans son bénéfice."
              :options="$arrivals->mapWithKeys(fn ($arrival) => [$arrival->id => $arrival->label.' — arrivé le '.$arrival->received_at->format('d/m/Y')])" />
          </div>
        @endif
        <div class="col-md-6"><x-select name="account" :label="$isIncome ? 'Reçu sur' : 'Payé depuis'" :value="$entry->account" :options="\App\Enums\TreasuryAccount::options()" required /></div>
        <div class="col-md-6"><x-input name="label" label="Libellé" :value="$entry->label" :placeholder="$isIncome ? 'Apport en capital...' : 'Loyer du mois de mars...'" required /></div>
        <div class="col-md-3"><x-input name="amount" type="number" step="{{ \App\Support\Money::step() }}" min="{{ \App\Support\Money::step() }}" label="Montant ({{ config('berex.currency') }})" :value="$entry->amount" required /></div>
        <div class="col-md-3"><x-input name="entry_date" type="date" label="Date" :value="$entry->entry_date?->toDateString()" :max="today()->toDateString()" required /></div>
        <div class="col-md-6"><x-input name="reference" label="Référence" :value="$entry->reference" placeholder="N° de reçu, de facture, de transaction..." /></div>
      </div>
    </section>

    <div class="form-actions">
      <a href="{{ $listUrl }}" class="btn btn-outline-secondary">Annuler</a>
      <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
    </div>
  </form>

  @if ($editing)
    <form method="POST" action="{{ route('admin.accounting.entries.destroy', $entry) }}" class="text-end mt-3" data-confirm="Supprimer « {{ $entry->label }} » ?" data-confirm-class="btn-danger" data-confirm-label="Supprimer">
      @csrf @method('DELETE')
      <button type="submit" class="btn btn-link text-danger btn-sm"><i class="bi bi-trash me-1"></i>Supprimer cette opération</button>
    </form>
  @endif
</x-layouts.app>
