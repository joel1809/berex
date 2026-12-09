<x-layouts.app title="Dettes fournisseurs">
  <x-page-head title="Dettes fournisseurs" subtitle="Valeur d'achat des lots reçus de chaque fournisseur, moins ce qui lui a été payé." :breadcrumbs="['Comptabilité', 'Dettes fournisseurs']">
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#supplierPaymentModal"><i class="bi bi-cash-coin me-1"></i>Payer un fournisseur</button>
  </x-page-head>

  <x-form-errors />

  <section class="row g-3 mb-4">
    <x-kpi icon="bi-truck" label="Total dû aux fournisseurs" :value="\App\Support\Money::format($totalDue)" :tone="$totalDue > 0 ? 'danger' : 'success'" />
  </section>

  <section class="card mb-3">
    <div class="card-pad pb-0"><div class="card-title-row"><h2>Situation par fournisseur</h2><span class="cell-sub">Pour régler un arrivage précis, utilisez sa fiche.</span></div></div>
    @if ($balances->isEmpty())
      <x-empty icon="bi-truck" title="Aucun achat fournisseur" text="Les montants apparaissent dès qu'un lot est réceptionné avec un fournisseur et un coût d'achat." />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Fournisseur</th><th class="text-end">Achats</th><th class="text-end">Payé</th><th class="text-end">Reste à payer</th></tr></thead>
          <tbody>
            @foreach ($balances as $balance)
              <tr>
                <td><a href="{{ route('admin.suppliers.edit', $balance['supplier']) }}" class="cell-main">{{ $balance['supplier']->name }}</a></td>
                <td class="text-end">@money($balance['purchases'])</td>
                <td class="text-end">@money($balance['paid'])</td>
                <td @class(['text-end fw-semibold', 'text-danger' => $balance['due'] > 0, 'text-success' => $balance['due'] <= 0])>
                  @money($balance['due'])@if ($balance['due'] < 0)<div class="cell-sub">avance</div>@endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  <section class="card">
    <div class="card-pad pb-0"><div class="card-title-row"><h2>Paiements fournisseurs</h2></div></div>
    @if ($payments->isEmpty())
      <x-empty icon="bi-wallet2" title="Aucun paiement fournisseur" />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Date</th><th>Fournisseur</th><th>Arrivage</th><th>Compte</th><th>Référence</th><th>Saisi par</th><th class="text-end">Montant</th><th></th></tr></thead>
          <tbody>
            @foreach ($payments as $payment)
              <tr>
                <td>{{ $payment->paid_at->format('d/m/Y') }}</td>
                <td>{{ $payment->supplier->name }}</td>
                <td>@if ($payment->arrival)<a href="{{ route('admin.arrivals.show', $payment->arrival) }}">{{ $payment->arrival->label }}</a>@else<span class="text-secondary">Acompte</span>@endif</td>
                <td>{{ $payment->account->label() }}</td>
                <td>{{ $payment->reference ?? '—' }}</td>
                <td>{{ $payment->recordedBy?->name ?? '—' }}</td>
                <td class="text-end fw-semibold">@money($payment->amount)</td>
                <td class="text-end">
                  <form method="POST" action="{{ route('admin.accounting.supplier-payments.destroy', $payment) }}" data-confirm="Supprimer ce paiement de {{ \App\Support\Money::format($payment->amount) }} ?" data-confirm-class="btn-danger" data-confirm-label="Supprimer">
                    @csrf @method('DELETE')
                    <button type="submit" class="icon-btn text-danger" aria-label="Supprimer" title="Supprimer"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <x-table-footer :paginator="$payments" />
    @endif
  </section>

  <div class="modal fade" id="supplierPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="POST" action="{{ route('admin.accounting.supplier-payments.store') }}" class="modal-content">
        @csrf
        <div class="modal-header"><h2 class="modal-title h5">Payer un fournisseur</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12"><x-select name="supplier_id" label="Fournisseur" :options="$suppliers->pluck('name', 'id')" placeholder="Choisir..." required /></div>
            <div class="col-sm-6"><x-input name="amount" type="number" step="0.01" min="0.01" label="Montant ({{ config('berex.currency') }})" required /></div>
            <div class="col-sm-6"><x-input name="paid_at" type="date" label="Date" :value="today()->toDateString()" :max="today()->toDateString()" required /></div>
            <div class="col-sm-6"><x-select name="account" label="Payé depuis" :options="$accounts" :value="\App\Enums\TreasuryAccount::Bank" required /></div>
            <div class="col-sm-6"><x-input name="reference" label="Référence" placeholder="N° virement, chèque..." /></div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
      </form>
    </div>
  </div>
</x-layouts.app>
