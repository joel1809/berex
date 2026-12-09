@props(['icon' => 'bi-inbox', 'title' => 'Rien à afficher', 'text' => null])
<div class="empty-state">
  <div class="empty-icon"><i class="bi {{ $icon }}"></i></div>
  <h2>{{ $title }}</h2>
  @if ($text)<p>{{ $text }}</p>@endif
  {{ $slot }}
</div>
