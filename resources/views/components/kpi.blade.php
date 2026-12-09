@props(['icon', 'label', 'value', 'meta' => null, 'href' => null, 'tone' => null])
<div {{ $attributes->class(['col-6 col-xl-3']) }}>
  @if ($href)<a href="{{ $href }}" class="text-reset text-decoration-none">@endif
  <div class="card kpi-card h-100">
    <div class="kpi-icon" @if ($tone) style="background: var(--{{ $tone }}-soft, rgba(var(--primary-rgb), .12)); color: var(--{{ $tone }}-color);" @endif><i class="bi {{ $icon }}"></i></div>
    <p class="kpi-label">{{ $label }}</p>
    <p class="kpi-value">{{ $value }}</p>
    @if ($meta)<p class="kpi-meta">{{ $meta }}</p>@endif
  </div>
  @if ($href)</a>@endif
</div>
