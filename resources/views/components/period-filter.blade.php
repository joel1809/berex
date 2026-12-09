@props(['action', 'from', 'to'])
@php
    $presets = [
        'Ce mois' => [today()->startOfMonth(), today()->endOfMonth()],
        'Mois dernier' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
        'Cette année' => [today()->startOfYear(), today()->endOfYear()],
        'Année dernière' => [today()->subYear()->startOfYear(), today()->subYear()->endOfYear()],
    ];
    $keep = request()->except(['du', 'au', 'page']);
@endphp
<form method="GET" action="{{ $action }}" class="table-toolbar">
  <div class="d-flex flex-wrap align-items-center gap-2">
    <label class="small text-secondary" for="period-from">Du</label>
    <input type="date" id="period-from" name="du" value="{{ $from->toDateString() }}" class="form-control form-control-sm w-auto">
    <label class="small text-secondary" for="period-to">au</label>
    <input type="date" id="period-to" name="au" value="{{ $to->toDateString() }}" class="form-control form-control-sm w-auto">
  </div>
  {{ $slot }}
  <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-funnel me-1"></i>Afficher</button>
  <div class="ms-auto d-flex flex-wrap gap-1">
    @foreach ($presets as $presetLabel => [$presetFrom, $presetTo])
      @php($isCurrent = $from->isSameDay($presetFrom) && $to->isSameDay($presetTo))
      <a href="{{ $action.'?'.http_build_query([...$keep, 'du' => $presetFrom->toDateString(), 'au' => $presetTo->toDateString()]) }}"
        @class(['btn btn-sm', 'btn-primary' => $isCurrent, 'btn-outline-secondary' => ! $isCurrent])>{{ $presetLabel }}</a>
    @endforeach
  </div>
</form>
