@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between">

        {{-- Mobile View (Simple & Highly Visible Pills) --}}
        <div class="flex justify-between w-full sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="flex items-center gap-1.5 px-4 py-2 bg-slate-50 border border-slate-200 text-slate-400 font-bold text-xs rounded-full shadow-sm cursor-not-allowed">
                    <i class="fa-solid fa-arrow-left"></i> Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="flex items-center gap-1.5 px-4 py-2 bg-white border border-slate-200 text-gede-600 hover:bg-gede-50 font-bold text-xs rounded-full shadow-sm active:scale-95 transition">
                    <i class="fa-solid fa-arrow-left"></i> Sebelumnya
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="flex items-center gap-1.5 px-4 py-2 bg-white border border-slate-200 text-gede-600 hover:bg-gede-50 font-bold text-xs rounded-full shadow-sm active:scale-95 transition">
                    Selanjutnya <i class="fa-solid fa-arrow-right"></i>
                </a>
            @else
                <span class="flex items-center gap-1.5 px-4 py-2 bg-slate-50 border border-slate-200 text-slate-400 font-bold text-xs rounded-full shadow-sm cursor-not-allowed">
                    Selanjutnya <i class="fa-solid fa-arrow-right"></i>
                </span>
            @endif
        </div>

        {{-- Desktop View --}}
        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <div>
                <p class="text-xs text-slate-600 leading-5 mb-0">
                    {!! __('Showing') !!}
                    @if ($paginator->firstItem())
                        <span class="font-bold text-slate-800">{{ $paginator->firstItem() }}</span>
                        {!! __('to') !!}
                        <span class="font-bold text-slate-800">{{ $paginator->lastItem() }}</span>
                    @else
                        {{ $paginator->count() }}
                    @endif
                    {!! __('of') !!}
                    <span class="font-bold text-slate-800">{{ $paginator->total() }}</span>
                    {!! __('results') !!}
                </p>
            </div>

            <div>
                <span class="relative z-0 flex gap-2">
                    {{-- Previous Page Link --}}
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                            <span class="relative inline-flex items-center w-10 h-10 justify-center text-sm font-medium text-slate-400 bg-slate-50 border border-slate-200 cursor-not-allowed rounded-xl" aria-hidden="true">
                                <i class="fa-solid fa-chevron-left text-xs"></i>
                            </span>
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="relative inline-flex items-center w-10 h-10 justify-center text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 focus:z-10 focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-gede-500 active:bg-slate-100 transition ease-in-out duration-150" aria-label="{{ __('pagination.previous') }}">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </a>
                    @endif

                    {{-- Pagination Elements --}}
                    @foreach ($elements as $element)
                        {{-- "Three Dots" Separator --}}
                        @if (is_string($element))
                            <span aria-disabled="true">
                                <span class="relative inline-flex items-center w-10 h-10 justify-center text-sm font-bold text-slate-500 bg-white border border-slate-200 cursor-default rounded-xl">{{ $element }}</span>
                            </span>
                        @endif

                        {{-- Array Of Links --}}
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page">
                                        <span class="relative z-10 inline-flex items-center w-10 h-10 justify-center text-sm font-black text-white bg-gede-600 shadow-md cursor-default rounded-xl">{{ $page }}</span>
                                    </span>
                                @else
                                    <a href="{{ $url }}" class="relative inline-flex items-center w-10 h-10 justify-center text-sm font-bold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 focus:z-10 focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-gede-500 active:bg-slate-100 transition ease-in-out duration-150 rounded-xl" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="relative inline-flex items-center w-10 h-10 justify-center text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 focus:z-10 focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-gede-500 active:bg-slate-100 transition ease-in-out duration-150" aria-label="{{ __('pagination.next') }}">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </a>
                    @else
                        <span aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                            <span class="relative inline-flex items-center w-10 h-10 justify-center text-sm font-medium text-slate-400 bg-slate-50 border border-slate-200 cursor-not-allowed rounded-xl" aria-hidden="true">
                                <i class="fa-solid fa-chevron-right text-xs"></i>
                            </span>
                        </span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif