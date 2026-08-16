@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between">

        {{-- Simple Pagination (Highly Visible Pills) --}}
        <div class="flex justify-between w-full">
            @if ($paginator->onFirstPage())
                <span class="flex items-center gap-1.5 px-4 py-2 bg-slate-50 border border-slate-200 text-slate-400 font-bold text-xs rounded-full shadow-sm cursor-not-allowed">
                    <i class="fa-solid fa-arrow-left"></i> Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex items-center gap-1.5 px-4 py-2 bg-white border border-slate-200 text-gede-600 hover:bg-gede-50 font-bold text-xs rounded-full shadow-sm active:scale-95 transition" aria-label="{{ __('pagination.previous') }}">
                    <i class="fa-solid fa-arrow-left"></i> Sebelumnya
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex items-center gap-1.5 px-4 py-2 bg-white border border-slate-200 text-gede-600 hover:bg-gede-50 font-bold text-xs rounded-full shadow-sm active:scale-95 transition" aria-label="{{ __('pagination.next') }}">
                    Selanjutnya <i class="fa-solid fa-arrow-right"></i>
                </a>
            @else
                <span class="flex items-center gap-1.5 px-4 py-2 bg-slate-50 border border-slate-200 text-slate-400 font-bold text-xs rounded-full shadow-sm cursor-not-allowed" aria-label="{{ __('pagination.next') }}">
                    Selanjutnya <i class="fa-solid fa-arrow-right"></i>
                </span>
            @endif
        </div>
    </nav>
@endif