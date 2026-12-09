@php($showCustomer = $showCustomer ?? true)
@if ($orders->isEmpty())
  <x-empty icon="bi-receipt" title="Aucune commande" text="Aucune commande ne correspond à ces critères." />
@else
  <div class="table-responsive">
    <table class="table data-table mb-0">
      <thead>
        <tr>
          <th>Commande</th>
          @if ($showCustomer)<th>Client</th>@endif
          <th>Demandeur</th>
          <th>Date</th>
          <th class="text-end">Montant</th>
          <th>Statut</th>
          <th>Paiement</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($orders as $order)
          <tr>
            <td><a href="{{ route('admin.orders.show', $order) }}" class="cell-main d-block">{{ $order->reference }}</a>@isset($order->items_count)<div class="cell-sub">{{ $order->items_count }} article(s)</div>@endisset</td>
            @if ($showCustomer)
              <td>
                <a href="{{ route('admin.customers.show', $order->customer) }}" class="text-reset">
                  <div class="cell-main">{{ $order->customer->name }}</div>
                  <div class="cell-sub"><i class="bi {{ $order->customer->type->icon() }} me-1"></i>{{ $order->customer->type->label() }}</div>
                </a>
              </td>
            @endif
            <td>{{ $order->contact?->name ?? '—' }}</td>
            <td>{{ $order->ordered_at->format('d/m/Y') }}</td>
            <td class="text-end fw-semibold">@money($order->total_amount)</td>
            <td><x-status :class="$order->status->badgeClass()" :label="$order->status->label()" /></td>
            <td><x-status :class="$order->paymentBadgeClass()" :label="$order->paymentLabel()" /></td>
            <td><div class="d-flex justify-content-end gap-1"><a class="icon-btn" href="{{ route('admin.orders.show', $order) }}" aria-label="Voir" title="Voir"><i class="bi bi-eye"></i></a><a class="icon-btn" href="{{ route('admin.orders.invoice', $order) }}" aria-label="Facture" title="Facture"><i class="bi bi-printer"></i></a>@if ($order->status !== \App\Enums\OrderStatus::Cancelled && $order->amountPaid() <= 0)<a class="icon-btn" href="{{ route('admin.orders.edit', $order) }}" aria-label="Modifier" title="Modifier"><i class="bi bi-pencil-square"></i></a>@endif</div></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
