@props(['action', 'placeholder' => 'Rechercher...'])
<form method="GET" action="{{ $action }}" class="table-toolbar">
  <div class="search-box">
    <i class="bi bi-search search-icon"></i>
    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm ps-5" placeholder="{{ $placeholder }}" aria-label="Rechercher">
  </div>
  {{ $slot }}
  <div class="ms-auto d-flex gap-2">
    <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filtrer</button>
    @if (request()->hasAny(['q', 'status', 'type', 'category', 'stock', 'expiry', 'method', 'mine', 'payment']))
      <a href="{{ $action }}" class="btn btn-outline-secondary btn-sm">Réinitialiser</a>
    @endif
  </div>
</form>
