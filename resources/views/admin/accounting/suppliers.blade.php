<x-layouts.app title="Paiements fournisseurs">
  <x-page-head title="Paiements fournisseurs" subtitle="Chaque arrivage est payé automatiquement dès son enregistrement." :breadcrumbs="['Trésorerie', 'Paiements fournisseurs']" />

  <x-form-errors />

  @if ($unsettledArrivals->isNotEmpty())
    <div class="alert alert-warning" role="alert">
      <strong>Arrivages enregistrés avant le paiement automatique et non réglés.</strong>
      Ouvrez chacun, vérifiez le compte de paiement, puis enregistrez pour le régler :
      <ul class="mb-0 small">
        @foreach ($unsettledArrivals as $arrival)
          <li><a href="{{ route('admin.arrivals.edit', $arrival) }}">{{ $arrival->label }}</a> : @money($arrival->purchase_cost - $arrival->supplier_payments_sum_amount)</li>
        @endforeach
      </ul>
    </div>
  @endif

  <section class="card mb-3">
    <div class="card-pad pb-0"><div class="card-title-row"><h2>Total par fournisseur</h2></div></div>
    @if ($totals->isEmpty())
      <x-empty icon="bi-truck" title="Aucun achat fournisseur" />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Fournisseur</th><th class="text-end">Paiements</th><th class="text-end">Total payé</th></tr></thead>
          <tbody>
            @foreach ($totals as $total)
              <tr>
                <td>@if ($total->supplier)<a href="{{ route('admin.suppliers.edit', $total->supplier) }}" class="cell-main">{{ $total->supplier->name }}</a>@else<span class="text-secondary">Non précisé</span>@endif</td>
                <td class="text-end">{{ $total->payments_count }}</td>
                <td class="text-end fw-semibold">@money($total->total_paid)</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  <section class="card">
    <div class="card-pad pb-0"><div class="card-title-row"><h2>Historique des paiements</h2></div></div>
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
                <td>{{ $payment->supplier?->name ?? 'Non précisé' }}</td>
                <td>@if ($payment->arrival)<a href="{{ route('admin.arrivals.show', $payment->arrival) }}">{{ $payment->arrival->label }}</a>@else<span class="text-secondary">Acompte</span>@endif</td>
                <td>{{ $payment->account->label() }}</td>
                <td>{{ $payment->reference ?? '—' }}</td>
                <td>{{ $payment->recordedBy?->name ?? '—' }}</td>
                <td class="text-end fw-semibold">@money($payment->amount)</td>
                <td class="text-end">
                  @unless ($payment->is_automatic)
                    <form method="POST" action="{{ route('admin.accounting.supplier-payments.destroy', $payment) }}" data-confirm="Supprimer ce paiement de {{ \App\Support\Money::format($payment->amount) }} ?" data-confirm-class="btn-danger" data-confirm-label="Supprimer">
                      @csrf @method('DELETE')
                      <button type="submit" class="icon-btn text-danger" aria-label="Supprimer" title="Supprimer"><i class="bi bi-trash"></i></button>
                    </form>
                  @endunless
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <x-table-footer :paginator="$payments" />
    @endif
  </section>
</x-layouts.app>
