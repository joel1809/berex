<x-layouts.app :title="'Facture '.$order->reference">
  <div class="page-head no-print">
    <div><h1 class="h4 mb-1">Facture {{ $order->reference }}</h1><p class="text-secondary mb-0">{{ $order->customer->name }}</p></div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Retour</a>
      <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Imprimer / PDF</button>
    </div>
  </div>

  <article class="doc">
    <div class="doc-head">
      <div>
        <img src="{{ asset('assets/images/berex-logo.png') }}" alt="{{ config('berex.company.name') }}" style="height: 44px;">
        <div class="cell-sub mt-2">
          <strong>{{ config('berex.company.name') }}</strong> — {{ config('berex.company.tagline') }}
          @if (config('berex.company.address'))<br>{{ config('berex.company.address') }}@endif
          @if (config('berex.company.phone'))<br>{{ config('berex.company.phone') }}@endif
          @if (config('berex.company.email'))<br>{{ config('berex.company.email') }}@endif
        </div>
      </div>
      <div class="text-end">
        <div class="h4 mb-1">{{ $order->status === \App\Enums\OrderStatus::Pending ? 'BON DE COMMANDE' : 'FACTURE' }}</div>
        <div class="cell-sub">N° {{ $order->reference }}</div>
        <div class="cell-sub">Date : {{ $order->ordered_at->format('d/m/Y') }}</div>
      </div>
    </div>

    @if ($order->status === \App\Enums\OrderStatus::Cancelled)
      <div class="doc-stamp">ANNULÉE</div>
    @elseif ($order->balanceDue() <= 0)
      <div class="doc-stamp">PAYÉE</div>
    @endif

    <div class="row g-4 mb-4">
      <div class="col-sm-6">
        <div class="doc-label">Facturé à</div>
        <strong>{{ $order->customer->name }}</strong> ({{ $order->customer->type->label() }})<br>
        @if ($order->delivery_address){{ $order->delivery_address }}<br>@endif
        {{ collect([$order->customer->phone, $order->customer->email])->filter()->implode(' · ') }}
        @if ($order->customer->tax_number)<br>N° contribuable : {{ $order->customer->tax_number }}@endif
      </div>
      <div class="col-sm-6">
        <div class="doc-label">Commande</div>
        Passée le {{ $order->ordered_at->format('d/m/Y') }}@if ($order->contact) par {{ $order->contact->name }}@endif<br>
        Statut : {{ $order->status->label() }}<br>
        @if ($order->delivered_at)Livrée le {{ $order->delivered_at->format('d/m/Y') }}@endif
      </div>
    </div>

    <table class="table doc-table">
      <thead><tr><th>Désignation</th><th class="text-center">Qté</th><th class="text-end">Prix unitaire</th><th class="text-end">Total</th></tr></thead>
      <tbody>
        @foreach ($order->items as $item)
          <tr><td>{{ $item->product->name }}<div class="cell-sub">{{ $item->product->reference }}</div></td><td class="text-center">{{ $item->quantity }} {{ $item->product->unit }}</td><td class="text-end">@money($item->unit_price)</td><td class="text-end">@money($item->line_total)</td></tr>
        @endforeach
      </tbody>
    </table>

    <div class="doc-totals">
      <div class="grand"><span>Total</span><span>@money($order->total_amount)</span></div>
      @if ($order->status !== \App\Enums\OrderStatus::Cancelled)
        <div><span>Déjà payé</span><span>@money($order->amountPaid())</span></div>
        <div><span>Reste à payer</span><span>@money($order->balanceDue())</span></div>
      @endif
    </div>

    <div class="doc-foot">
      @foreach ($order->payments as $payment)
        Paiement de @money($payment->amount) reçu le {{ $payment->paid_at->format('d/m/Y') }} ({{ $payment->method->label() }}{{ $payment->reference ? ', réf. '.$payment->reference : '' }}).<br>
      @endforeach
      Merci pour votre confiance.
    </div>
  </article>
</x-layouts.app>
