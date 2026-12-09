@php($status = $order->status)
<div class="workflow mb-3">
  <div class="workflow-step done"><i class="bi bi-cart-check"></i><div><div class="cell-main">Commande reçue</div><div class="cell-sub">{{ $order->ordered_at->format('d/m/Y') }}</div></div></div>
  @if ($status === \App\Enums\OrderStatus::Cancelled)
    <div class="workflow-step cancelled"><i class="bi bi-x-circle"></i><div><div class="cell-main">Annulée</div><div class="cell-sub">{{ $order->cancelled_at?->format('d/m/Y H:i') }}</div></div></div>
  @else
    <div @class(['workflow-step', 'done' => $order->validated_at])><i class="bi bi-clipboard-check"></i><div><div class="cell-main">Validée &amp; préparée</div><div class="cell-sub">{{ $order->validated_at?->format('d/m/Y H:i') ?? 'En attente' }}</div></div></div>
    <div @class(['workflow-step', 'done' => $order->delivered_at])><i class="bi bi-truck"></i><div><div class="cell-main">Livrée</div><div class="cell-sub">{{ $order->delivered_at?->format('d/m/Y H:i') ?? '—' }}</div></div></div>
    <div @class(['workflow-step', 'done' => $order->balanceDue() <= 0])><i class="bi bi-cash-coin"></i><div><div class="cell-main">Payée</div><div class="cell-sub">{{ $order->paymentLabel() }}</div></div></div>
  @endif
</div>
