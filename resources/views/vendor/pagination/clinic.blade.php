@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="no-print flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-sm">
        <p class="text-slate-500">Showing <b class="font-semibold text-slate-700">{{ $paginator->firstItem() }}</b>–<b class="font-semibold text-slate-700">{{ $paginator->lastItem() }}</b> of <b class="font-semibold text-slate-700">{{ number_format($paginator->total()) }}</b></p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="rounded-lg px-3 py-1.5 text-slate-300">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-lg px-3 py-1.5 font-medium text-slate-600 hover:bg-slate-100">Previous</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-1 text-slate-400">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="min-w-8 rounded-lg bg-brand-600 px-2.5 py-1.5 text-center font-semibold text-white shadow-brand">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="hidden min-w-8 rounded-lg px-2.5 py-1.5 text-center font-medium text-slate-600 hover:bg-slate-100 sm:inline-block">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-lg px-3 py-1.5 font-medium text-slate-600 hover:bg-slate-100">Next</a>
            @else
                <span class="rounded-lg px-3 py-1.5 text-slate-300">Next</span>
            @endif
        </div>
    </nav>
@endif
