@if($paginator->hasPages())
<div class="flex items-center justify-between px-5 py-3 border-t border-zinc-100">
    <p class="text-xs text-zinc-400">
        Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
    </p>
    <div class="flex items-center gap-1">
        {{-- Prev --}}
        @if($paginator->onFirstPage())
            <span class="px-3 py-1.5 text-xs text-zinc-300 rounded-lg cursor-not-allowed">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="px-3 py-1.5 text-xs text-zinc-600 hover:bg-zinc-100 rounded-lg transition-colors">Sebelumnya</a>
        @endif

        @foreach($paginator->getUrlRange(max(1,$paginator->currentPage()-2), min($paginator->lastPage(),$paginator->currentPage()+2)) as $page => $url)
            @if($page == $paginator->currentPage())
                <span class="px-3 py-1.5 text-xs font-semibold bg-amber-500 text-zinc-900 rounded-lg">{{ $page }}</span>
            @else
                <a href="{{ $url }}" class="px-3 py-1.5 text-xs text-zinc-600 hover:bg-zinc-100 rounded-lg transition-colors">{{ $page }}</a>
            @endif
        @endforeach

        {{-- Next --}}
        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="px-3 py-1.5 text-xs text-zinc-600 hover:bg-zinc-100 rounded-lg transition-colors">Berikutnya</a>
        @else
            <span class="px-3 py-1.5 text-xs text-zinc-300 rounded-lg cursor-not-allowed">Berikutnya</span>
        @endif
    </div>
</div>
@endif
