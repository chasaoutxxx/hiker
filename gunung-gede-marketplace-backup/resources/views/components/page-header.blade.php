@props([
    'thin' => false,
    'title' => null,
    'subtitle' => null,
    'breadcrumbs' => [],
    'containerClass' => 'max-w-5xl',
])

@if($thin)
    {{-- Thin: breadcrumb-only bar --}}
    <div {{ $attributes->merge(['class' => 'bg-white border-b border-slate-100 shadow-sm hidden sm:block']) }}>
        <div class="{{ $containerClass }} mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center text-xs text-slate-500 font-medium py-3 gap-1">
                @foreach($breadcrumbs as $i => $crumb)
                    @if($i > 0)
                        <span class="mx-1.5 text-slate-300">/</span>
                    @endif
                    @if(isset($crumb[1]) && $crumb[1])
                        <a href="{{ $crumb[1] }}" class="hover:text-slate-800 transition whitespace-nowrap">{{ $crumb[0] }}</a>
                    @else
                        <span class="text-slate-800 font-semibold truncate max-w-[200px]">{{ $crumb[0] }}</span>
                    @endif
                @endforeach
            </nav>
        </div>
    </div>
@else
    {{-- Full: breadcrumb + title + subtitle, no background image --}}
    <div {{ $attributes->merge(['class' => 'bg-white border-b border-slate-100 py-6 lg:py-8 shadow-sm']) }}>
        <div class="{{ $containerClass }} mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Breadcrumb --}}
            <nav class="flex flex-wrap items-center text-xs text-slate-500 font-medium mb-3 lg:mb-4 gap-1">
                @foreach($breadcrumbs as $i => $crumb)
                    @if($i > 0)
                        <span class="mx-1.5 text-slate-300">/</span>
                    @endif
                    @if(isset($crumb[1]) && $crumb[1])
                        <a href="{{ $crumb[1] }}" class="hover:text-slate-800 transition whitespace-nowrap">{{ $crumb[0] }}</a>
                    @else
                        <span class="text-slate-800 font-semibold truncate max-w-[200px]">{{ $crumb[0] }}</span>
                    @endif
                @endforeach
            </nav>

            {{-- Title block: always full width --}}
            @if($title)
                <h1 class="text-xl lg:text-2.5xl font-black font-outfit leading-tight tracking-tight text-slate-900">{{ $title }}</h1>
            @endif
            @if($subtitle)
                <p class="text-slate-500 text-xs lg:text-sm mt-1.5 lg:mt-2 leading-relaxed font-medium">{{ $subtitle }}</p>
            @endif

            {{-- Extra slot: shown below title, float right on sm+ --}}
            @isset($extra)
                @if($extra->isNotEmpty())
                    <div class="mt-4">{{ $extra }}</div>
                @endif
            @endisset

            {{-- Stats strip --}}
            @isset($stats)
                <div class="flex flex-wrap gap-2.5 lg:gap-3 mt-4 pt-4 border-t border-slate-100 text-xs lg:text-sm text-slate-600">
                    {{ $stats }}
                </div>
            @endisset

        </div>
    </div>
@endif
