<x-layouts.app title="Paiements">
  <x-page-head title="Paiements" subtitle="Encaissements enregistrés sur les commandes." :breadcrumbs="['Paiements']" />

  <section class="row g-3 mb-4">
    <x-kpi icon="bi-cash-coin" label="Encaissé ce mois" :value="\App\Support\Money::format($monthTotal)" />
  </section>

  <div class="card">
    <x-filter-bar :action="route('admin.payments.index')" placeholder="N° de commande ou client...">
      <select name="method" class="form-select form-select-sm w-auto" aria-label="Mode de paiement">
        <option value="">Tous les modes</option>
        @foreach ($methods as $method)
          <option value="{{ $method->value }}" @selected(request('method') === $method->value)>{{ $method->label() }}</option>
        @endforeach
      </select>
    </x-filter-bar>
    @if ($payments->isEmpty())
      <x-empty icon="bi-wallet2" title="Aucun paiement" />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Date</th><th>Commande</th><th>Client</th><th>Mode</th><th>Référence</th><th>Saisi par</th><th class="text-end">Montant</th></tr></thead>
          <tbody>
            @foreach ($payments as $payment)
              <tr>
                <td>{{ $payment->paid_at->format('d/m/Y') }}</td>
                <td><a href="{{ route('admin.orders.show', $payment->order) }}" class="cell-main">{{ $payment->order->reference }}</a></td>
                <td>{{ $payment->order->customer->name }}</td>
                <td>{{ $payment->method->label() }}</td>
                <td>{{ $payment->reference ?? '—' }}</td>
                <td>{{ $payment->recordedBy?->name ?? '—' }}</td>
                <td class="text-end fw-semibold">@money($payment->amount)</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <x-table-footer :paginator="$payments" />
    @endif
  </div>
</x-layouts.app>
