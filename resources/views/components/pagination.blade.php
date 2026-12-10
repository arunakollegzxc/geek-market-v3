@if($paginator->hasPages())
<nav class="pagination" aria-label="Страницы">
<span>Показано {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} из {{ $paginator->total() }}</span>
<div>
@if($paginator->onFirstPage())<span class="page disabled">←</span>
@else
<a class="page" href="{{ $paginator->previousPageUrl() }}" aria-label="Предыдущая">←</a>
@endif
@foreach($elements as $element)@if(is_string($element))<span class="page">{{ $element }}</span>
@else
 @foreach($element as $page => $url)<a class="page {{ $page === $paginator->currentPage() ? 'current' : '' }}" href="{{ $url }}" @if($page === $paginator->currentPage()) aria-current="page" 
@endif
>{{ $page }}</a>
@endforeach
@endif
@endforeach
@if($paginator->hasMorePages())<a class="page" href="{{ $paginator->nextPageUrl() }}" aria-label="Следующая">→</a>
@else
<span class="page disabled">→</span>
@endif
</div>
</nav>
@endif
