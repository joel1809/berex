@php
    $editing = $entry->exists;
    $noun = $isIncome ? 'recette' : 'dépense';
    $title = $editing ? 'Modifier la '.$noun : 'Nouvelle '.$noun;
    $categories = $isIncome ? \App\Enums\CashEntryCategory::incomes() : \App\Enums\CashEntryCategory::expenses();
@endphp
<x-layouts.app :title="$title">
  <x-page-head :title="$title"
    :subtitle="$isIncome ? 'Argent reçu hors ventes : apport, solde d\'ouverture d\'un compte, autre recette.' : 'Argent sorti hors achats fournisseurs et frais d\'arrivage.'"
    :breadcrumbs="['Comptabilité', 'Dépenses & recettes' => route('admin.accounting.entries.index'), $editing ? 'Modifier' : 'Nouvelle']" />

  <x-form-errors />

  <form method="POST" action="{{ $editing ? route('admin.accounting.entries.update', $entry) : route('admin.accounting.entries.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <section class="card card-pad mb-3">
      <div class="row g-3">
        <div class="col-md-6">
          <x-select name="category" label="Catégorie" :value="$entry->category" :options="collect($categories)->mapWithKeys(fn ($category) => [$category->value => $category->label()])" placeholder="Choisir..." required
            :hint="$isIncome ? 'Le solde d\'ouverture et l\'apport ne comptent pas dans le bénéfice.' : 'Le retrait de l\'exploitant ne compte pas dans le bénéfice.'" />
        </div>
        <div class="col-md-6"><x-select name="account" :label="$isIncome ? 'Reçu sur' : 'Payé depuis'" :value="$entry->account" :options="\App\Enums\TreasuryAccount::options()" required /></div>
        <div class="col-md-6"><x-input name="label" label="Libellé" :value="$entry->label" :placeholder="$isIncome ? 'Apport en capital...' : 'Loyer du mois de mars...'" required /></div>
        <div class="col-md-3"><x-input name="amount" type="number" step="0.01" min="0.01" label="Montant ({{ config('berex.currency') }})" :value="$entry->amount" required /></div>
        <div class="col-md-3"><x-input name="entry_date" type="date" label="Date" :value="$entry->entry_date?->toDateString()" :max="today()->toDateString()" required /></div>
        <div class="col-md-6"><x-input name="reference" label="Référence" :value="$entry->reference" placeholder="N° de reçu, de facture, de transaction..." /></div>
      </div>
    </section>

    <div class="form-actions">
      <a href="{{ route('admin.accounting.entries.index') }}" class="btn btn-outline-secondary">Annuler</a>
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
