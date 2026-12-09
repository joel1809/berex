@php($showProduct = $showProduct ?? true)
@if ($movements->isEmpty())
  <x-empty icon="bi-arrow-left-right" title="Aucun mouvement" />
@else
  <div class="table-responsive">
    <table class="table data-table mb-0">
      <thead><tr><th>Date</th>@if ($showProduct)<th>Produit</th>@endif<th>Type</th><th>Lot</th><th class="text-end">Quantité</th><th>Motif / référence</th><th>Par</th></tr></thead>
      <tbody>
        @foreach ($movements as $movement)
          <tr>
            <td><div>{{ $movement->created_at->format('d/m/Y') }}</div><div class="cell-sub">{{ $movement->created_at->format('H:i') }}</div></td>
            @if ($showProduct)
              <td><a href="{{ route('admin.products.show', $movement->product) }}" class="cell-main d-block">{{ $movement->product->name }}</a><div class="cell-sub">{{ $movement->product->reference }}</div></td>
            @endif
            <td><x-status :class="$movement->type->badgeClass()" :label="$movement->type->label()" /></td>
            <td>{{ $movement->batch?->lot_number ?? '—' }}@if ($movement->batch?->arrival)<div class="cell-sub"><a href="{{ route('admin.arrivals.show', $movement->batch->arrival) }}">{{ $movement->batch->arrival->label }}</a></div>@endif</td>
            <td @class(['text-end', 'qty-positive' => $movement->quantity > 0, 'qty-negative' => $movement->quantity < 0])>{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
            <td>
              @if ($movement->order)
                <a href="{{ route('admin.orders.show', $movement->order) }}">{{ $movement->reason }}</a>
              @else
                {{ $movement->reason ?? '—' }}
              @endif
            </td>
            <td>{{ $movement->user?->name ?? '—' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <x-table-footer :paginator="$movements" />
@endif
