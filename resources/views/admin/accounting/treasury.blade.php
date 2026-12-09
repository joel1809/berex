<x-layouts.app title="Trésorerie">
  <x-page-head title="Trésorerie" subtitle="Soldes des comptes et journal de tous les mouvements d'argent." :breadcrumbs="['Comptabilité', 'Trésorerie']">
    <a href="{{ route('admin.accounting.entries.create') }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-dash-circle me-1"></i>Nouvelle dépense</a>
    <a href="{{ route('admin.accounting.entries.create', ['type' => 'recette']) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-plus-circle me-1"></i>Nouvelle recette</a>
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#transferModal"><i class="bi bi-arrow-left-right me-1"></i>Virement entre comptes</button>
  </x-page-head>

  <x-form-errors />

  <section class="row g-3 mb-4" aria-label="Soldes actuels">
    @foreach ($accounts as $treasuryAccount)
      <x-kpi :icon="$treasuryAccount->icon()" :label="'Solde '.$treasuryAccount->label()" :value="\App\Support\Money::format($balances[$treasuryAccount->value])"
        :tone="$balances[$treasuryAccount->value] < 0 ? 'danger' : null" :href="route('admin.accounting.treasury', [...request()->except('compte'), 'compte' => $treasuryAccount->value])" />
    @endforeach
    <x-kpi icon="bi-wallet2" label="Trésorerie totale" :value="\App\Support\Money::format(array_sum($balances))" :tone="array_sum($balances) < 0 ? 'danger' : 'success'" meta="Au {{ today()->format('d/m/Y') }}" />
  </section>

  <div class="card">
    <x-period-filter :action="route('admin.accounting.treasury')" :from="$from" :to="$to">
      <select name="compte" class="form-select form-select-sm w-auto" aria-label="Compte">
        <option value="">Tous les comptes</option>
        @foreach ($accounts as $treasuryAccount)
          <option value="{{ $treasuryAccount->value }}" @selected($account === $treasuryAccount)>{{ $treasuryAccount->label() }}</option>
        @endforeach
      </select>
    </x-period-filter>

    <div class="card-pad py-2 d-flex flex-wrap gap-4 small">
      <span>Solde au {{ $from->copy()->subDay()->format('d/m/Y') }} : <strong>@money($journal['opening'])</strong></span>
      <span class="text-success">Entrées : <strong>@money($journal['inflow'])</strong></span>
      <span class="text-danger">Sorties : <strong>@money($journal['outflow'])</strong></span>
      <span>Solde au {{ $to->format('d/m/Y') }} : <strong>@money($journal['closing'])</strong></span>
    </div>

    @if ($journal['lines']->isEmpty())
      <x-empty icon="bi-journal-text" title="Aucun mouvement sur cette période" />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Date</th><th>Opération</th><th>Compte</th><th class="text-end">Entrée</th><th class="text-end">Sortie</th><th class="text-end">Solde</th><th></th></tr></thead>
          <tbody>
            @foreach ($journal['lines'] as $line)
              <tr>
                <td>{{ $line['date']->format('d/m/Y') }}</td>
                <td>
                  @if ($line['url'])<a href="{{ $line['url'] }}" class="cell-main d-block">{{ $line['label'] }}</a>@else<span class="cell-main d-block">{{ $line['label'] }}</span>@endif
                  <div class="cell-sub">{{ $line['detail'] }}</div>
                </td>
                <td>{{ $line['account']->label() }}</td>
                <td class="text-end text-success fw-semibold">{{ $line['amount'] > 0 ? \App\Support\Money::format($line['amount']) : '' }}</td>
                <td class="text-end text-danger fw-semibold">{{ $line['amount'] < 0 ? \App\Support\Money::format(-$line['amount']) : '' }}</td>
                <td class="text-end">@money($line['balance'])</td>
                <td class="text-end">
                  @if ($line['transfer'])
                    <form method="POST" action="{{ route('admin.accounting.transfers.destroy', $line['transfer']) }}" data-confirm="Supprimer ce virement ?" data-confirm-class="btn-danger" data-confirm-label="Supprimer">
                      @csrf @method('DELETE')
                      <button type="submit" class="icon-btn text-danger" aria-label="Supprimer" title="Supprimer"><i class="bi bi-trash"></i></button>
                    </form>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>

  <div class="modal fade" id="transferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="POST" action="{{ route('admin.accounting.transfers.store') }}" class="modal-content">
        @csrf
        <div class="modal-header"><h2 class="modal-title h5">Virement entre comptes</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
        <div class="modal-body">
          <p class="small text-secondary">Par exemple : versement des espèces de la caisse à la banque. Le bénéfice n'est pas modifié.</p>
          <div class="row g-3">
            <div class="col-sm-6"><x-select name="from_account" label="De" :options="\App\Enums\TreasuryAccount::options()" :value="\App\Enums\TreasuryAccount::Cash" required /></div>
            <div class="col-sm-6"><x-select name="to_account" label="Vers" :options="\App\Enums\TreasuryAccount::options()" :value="\App\Enums\TreasuryAccount::Bank" required /></div>
            <div class="col-sm-6"><x-input name="amount" type="number" step="0.01" min="0.01" label="Montant ({{ config('berex.currency') }})" required /></div>
            <div class="col-sm-6"><x-input name="transferred_at" type="date" label="Date" :value="today()->toDateString()" :max="today()->toDateString()" required /></div>
            <div class="col-12"><x-input name="label" label="Libellé" placeholder="Versement en banque, retrait..." /></div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
      </form>
    </div>
  </div>
</x-layouts.app>
