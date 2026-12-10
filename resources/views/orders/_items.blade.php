{{-- Ordered lines with totals. Set $lotsByProduct to show which lots were used. --}}
<div class="table-responsive">
  <table class="table data-table mb-0">
    <thead><tr><th>Produit</th><th class="text-end">Quantité</th><th class="text-end">Prix unitaire</th><th class="text-end">Total</th></tr></thead>
    <tbody>
      @foreach ($order->items as $item)
        <tr>
          <td>
            <div class="cell-main">{{ $item->product->name }}</div>
            <div class="cell-sub">{{ $item->product->reference }}</div>
            @if ($item->arrival)
              <div class="cell-sub"><i class="bi bi-box-seam me-1"></i>Arrivage choisi : <a href="{{ route('admin.arrivals.show', $item->arrival) }}">{{ $item->arrival->label }}</a></div>
            @endif
            @if (! empty($lotsByProduct[$item->product_id]))
              <div class="cell-sub"><i class="bi bi-truck me-1"></i>Provenance : {{ $lotsByProduct[$item->product_id] }}</div>
            @endif
          </td>
          <td class="text-end">{{ $item->quantity }} {{ $item->product->unit }}</td>
          <td class="text-end">@money($item->unit_price)</td>
          <td class="text-end fw-semibold">@money($item->line_total)</td>
        </tr>
      @endforeach
    </tbody>
    <tfoot>
      <tr><th colspan="3" class="text-end">Total</th><th class="text-end">@money($order->total_amount)</th></tr>
      @if ($order->status !== \App\Enums\OrderStatus::Cancelled)
        <tr><td colspan="3" class="text-end text-secondary">Déjà payé</td><td class="text-end">@money($order->amountPaid())</td></tr>
        <tr><th colspan="3" class="text-end">Reste à payer</th><th class="text-end">@money($order->balanceDue())</th></tr>
      @endif
    </tfoot>
  </table>
</div>
