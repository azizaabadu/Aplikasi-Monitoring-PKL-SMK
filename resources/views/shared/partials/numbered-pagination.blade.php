@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
        <p class="text-[11px] font-medium text-slate-500">
            Menampilkan <span class="font-bold text-slate-700">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            dari <span class="font-bold text-slate-700">{{ $paginator->total() }}</span> data
        </p>
        <div class="max-w-full overflow-x-auto rounded-lg shadow-sm">
            <div class="inline-flex min-w-max overflow-hidden rounded-lg border border-slate-600 bg-slate-800">
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" class="flex h-10 w-11 items-center justify-center border-r border-slate-600 bg-slate-700 text-slate-400"><i class="fa-solid fa-chevron-left text-xs"></i><span class="sr-only">Halaman sebelumnya</span></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="flex h-10 w-11 items-center justify-center border-r border-slate-600 bg-slate-700 text-slate-200 transition hover:bg-slate-600"><i class="fa-solid fa-chevron-left text-xs"></i></a>
                @endif

                @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 3), min($paginator->lastPage(), $paginator->currentPage() + 3)) as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span aria-current="page" class="flex h-10 min-w-12 items-center justify-center border-r border-slate-600 bg-slate-600 px-3 text-sm font-extrabold text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Ke halaman {{ $page }}" class="flex h-10 min-w-12 items-center justify-center border-r border-slate-600 px-3 text-sm font-semibold text-slate-200 transition hover:bg-slate-700">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="flex h-10 w-11 items-center justify-center bg-slate-800 text-slate-200 transition hover:bg-slate-700"><i class="fa-solid fa-chevron-right text-xs"></i></a>
                @else
                    <span aria-disabled="true" class="flex h-10 w-11 items-center justify-center bg-slate-800 text-slate-500"><i class="fa-solid fa-chevron-right text-xs"></i><span class="sr-only">Halaman berikutnya</span></span>
                @endif
            </div>
        </div>
    </nav>
@endif
