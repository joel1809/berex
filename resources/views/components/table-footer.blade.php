@props(['paginator'])
@if ($paginator->total() > 0)
  <div class="table-footer">
    <span>Affichage {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} sur {{ $paginator->total() }}</span>
    <nav aria-label="Pages">{{ $paginator->onEachSide(1)->links('pagination::simple-bootstrap-5') }}</nav>
  </div>
@endif
