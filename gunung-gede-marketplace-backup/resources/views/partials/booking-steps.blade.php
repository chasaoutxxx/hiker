@php
    $steps = [
        1 => ['label' => 'Jalur', 'icon' => 'fa-solid fa-route'],
        2 => ['label' => 'Booking', 'icon' => 'fa-solid fa-pen-to-square'],
        3 => ['label' => 'Paket', 'icon' => 'fa-solid fa-box'],
        4 => ['label' => 'Bayar', 'icon' => 'fa-solid fa-credit-card'],
        5 => ['label' => 'Basecamp', 'icon' => 'fa-solid fa-campground'],
        6 => ['label' => 'Selesai', 'icon' => 'fa-solid fa-flag-checkered'],
    ];
    $current = $current ?? 1;
    $done = $done ?? [];
@endphp

<div class="bg-white border border-slate-100 rounded-2xl p-4 sm:p-5 shadow-sm mb-6 overflow-hidden">
    <div class="flex items-center justify-between w-full max-w-4xl mx-auto text-[11px] md:text-xs font-bold text-slate-400 gap-1 sm:gap-2 py-1">
        @foreach($steps as $num => $s)
            @if($num > 1)
                <div class="flex-1 h-0.5 min-w-[6px] max-w-[30px] transition-all
                    {{ in_array($num, $done) || $num <= $current ? 'bg-gede-500' : 'bg-slate-200' }}">
                </div>
            @endif
            @php
                $isDone = in_array($num, $done);
                $isCurrent = $num === $current;
                $isLocked = ($num === 5 && !in_array(5, $done) && !$isCurrent);
            @endphp
            <div class="flex flex-col sm:flex-row items-center gap-1 sm:gap-1.5 shrink-0
                {{ $isCurrent ? 'text-gede-700 font-extrabold' : ($isDone ? 'text-gede-600' : 'text-slate-400') }}">
                <span class="w-7 h-7 rounded-full flex items-center justify-center text-[11px] font-black transition-all
                    {{ $isDone ? 'bg-gede-100 text-gede-700' : ($isCurrent ? 'bg-gede-600 text-white shadow-md shadow-gede-600/30 ring-4 ring-gede-100' : 'bg-slate-100 text-slate-400') }}">
                    @if($isLocked)
                        <i class="fa-solid fa-lock text-[10px]"></i>
                    @elseif($isDone)
                        <i class="fa-solid fa-check"></i>
                    @else
                        {{ $num }}
                    @endif
                </span>
                <span class="text-[10px] sm:text-xs font-outfit whitespace-nowrap {{ $isCurrent ? 'font-black text-gede-800' : '' }}">
                    {{ $s['label'] }}
                    @if($num === 5 && $isLocked)
                        <span class="hidden md:inline text-[9px] font-bold text-amber-600 bg-amber-50 px-1 py-0.2 rounded ml-0.5">(Lunas)</span>
                    @endif
                </span>
            </div>
        @endforeach
    </div>
</div>
