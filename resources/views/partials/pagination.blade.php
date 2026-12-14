@if ($paginator->hasPages())
  <nav class="pagination-bar" role="navigation" aria-label="Pagination Navigation">
    <div class="pagination-summary">
      Showing <strong>{{ $paginator->firstItem() }}</strong> to <strong>{{ $paginator->lastItem() }}</strong> of <strong>{{ $paginator->total() }}</strong> results
    </div>
    <ul class="pagination-list">
      @if ($paginator->onFirstPage())
        <li class="page-item disabled" aria-disabled="true"><span class="page-link">&lsaquo; Prev</span></li>
      @else
        <li class="page-item"><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo; Prev</a></li>
      @endif

      @foreach ($elements as $element)
        @if (is_string($element))
          <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
        @endif

        @if (is_array($element))
          @foreach ($element as $page => $url)
            @if ($page == $paginator->currentPage())
              <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
            @else
              <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
            @endif
          @endforeach
        @endif
      @endforeach

      @if ($paginator->hasMorePages())
        <li class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Next &rsaquo;</a></li>
      @else
        <li class="page-item disabled" aria-disabled="true"><span class="page-link">Next &rsaquo;</span></li>
      @endif
    </ul>
  </nav>
@endif
