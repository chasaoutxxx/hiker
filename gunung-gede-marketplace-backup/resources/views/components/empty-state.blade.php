@php
    $state = $state ?? 'empty'; // empty, error, loading
    $icon = $icon ?? '';
    $title = $title ?? '';
    $message = $message ?? '';
    $actionUrl = $actionUrl ?? '';
    $actionText = $actionText ?? '';
    $retryAction = $retryAction ?? ''; // JS function name for retry
@endphp

<div {{ $attributes->merge(['class' => 'text-center py-12 px-4']) }}>
    @if($state === 'loading')
        {{-- Loading State --}}
        <div class="flex flex-col items-center gap-4">
            <div class="w-14 h-14 border-4 border-gede-200 border-t-gede-600 rounded-full animate-spin"></div>
            <div>
                <p class="text-sm font-bold text-gede-700">{{ $title ?: 'Memuat data...' }}</p>
                @if($message)
                    <p class="text-xs text-slate-500 mt-1">{{ $message }}</p>
                @endif
            </div>
        </div>

    @elseif($state === 'error')
        {{-- Error State --}}
        <div class="flex flex-col items-center gap-4">
            <div class="w-16 h-16 bg-red-50 rounded-2xl flex items-center justify-center">
                <i class="fa-solid {{ $icon ?: 'fa-circle-exclamation' }} text-2xl text-red-400"></i>
            </div>
            <div>
                <p class="text-sm font-bold text-slate-700">{{ $title ?: 'Terjadi Kesalahan' }}</p>
                @if($message)
                    <p class="text-xs text-slate-500 mt-1 max-w-xs mx-auto">{{ $message }}</p>
                @endif
            </div>
            <div class="flex gap-3 mt-2">
                @if($retryAction)
                    <button type="button" onclick="{{ $retryAction }}"
                        class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition inline-flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-rotate"></i> Coba Lagi
                    </button>
                @endif
                @if($actionUrl)
                    <a href="{{ $actionUrl }}"
                       class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-arrow-right"></i> {{ $actionText ?: 'Lanjutkan' }}
                    </a>
                @endif
            </div>
        </div>

    @else
        {{-- Empty State (default) --}}
        <div class="flex flex-col items-center gap-4">
            <div class="w-16 h-16 bg-slate-50 rounded-2xl flex items-center justify-center">
                <i class="fa-solid {{ $icon ?: 'fa-box-open' }} text-2xl text-gray-300"></i>
            </div>
            <div>
                <p class="text-sm font-bold text-slate-700">{{ $title ?: 'Tidak Ada Data' }}</p>
                @if($message)
                    <p class="text-xs text-slate-500 mt-1 max-w-xs mx-auto">{{ $message }}</p>
                @endif
            </div>
            @if($slot ?? false)
                <div class="mt-2">{{ $slot }}</div>
            @endif
            @if($actionUrl)
                <a href="{{ $actionUrl }}"
                   class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition inline-flex items-center gap-2 mt-2">
                    <i class="fa-solid fa-plus"></i> {{ $actionText ?: 'Tambah Baru' }}
                </a>
            @endif
        </div>
    @endif
</div>