@props(['title', 'subtitle' => null, 'breadcrumbs' => []])
@if ($breadcrumbs)
  <nav aria-label="Fil d'Ariane">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('home') }}">Accueil</a></li>
      @foreach ($breadcrumbs as $crumbLabel => $crumbUrl)
        @if ($loop->last)
          <li class="breadcrumb-item active" aria-current="page">{{ is_int($crumbLabel) ? $crumbUrl : $crumbLabel }}</li>
        @elseif (is_int($crumbLabel))
          <li class="breadcrumb-item">{{ $crumbUrl }}</li>
        @else
          <li class="breadcrumb-item"><a href="{{ $crumbUrl }}">{{ $crumbLabel }}</a></li>
        @endif
      @endforeach
    </ol>
  </nav>
@endif
<div {{ $attributes->class(['page-head']) }}>
  <div>
    <h1 class="h4 mb-1">{{ $title }}</h1>
    @if ($subtitle)<p class="text-secondary mb-0">{{ $subtitle }}</p>@endif
  </div>
  @if (! $slot->isEmpty())
    <div class="d-flex flex-wrap gap-2">{{ $slot }}</div>
  @endif
</div>
