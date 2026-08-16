@props([
    'currentStep' => 3, // 1: Pilih Jalur, 2: Form Booking, 3: Pembayaran, 4: Selesai
    'status' => 'pending',
    'bookingUuid' => null,
])

@php
    $steps = [
        1 => ['title' => 'Pilih Jalur', 'icon' => 'fa-mountain'],
        2 => ['title' => 'Form Booking', 'icon' => 'fa-clipboard-list'],
        3 => ['title' => 'Pembayaran', 'icon' => 'fa-credit-card'],
        4 => ['title' => 'Selesai', 'icon' => 'fa-circle-check'],
    ];

    $isLunas = in_array($status, ['lunas', 'confirmed', 'completed']);
@endphp

<div class="w-full py-3 sm:py-4 px-2 sm:px-6 mb-6 bg-white rounded-2xl border border-slate-200/80 shadow-xs">
    <div class="relative max-w-4xl mx-auto py-1">
        <!-- Connecting Lines Container -->
        <div class="absolute top-4 sm:top-5 left-6 right-6 sm:left-12 sm:right-12 flex h-0.5 z-0">
            @for($i = 1; $i <= 3; $i++)
                <div class="flex-1 transition-colors {{ $currentStep > $i ? 'bg-[#006E4F]' : 'bg-slate-200' }}"></div>
            @endfor
        </div>

        <div class="flex items-start justify-between w-full relative z-10">
            @foreach($steps as $stepNumber => $step)
                @php
                    $isActive = $currentStep == $stepNumber;
                    $isCompleted = $currentStep > $stepNumber || ($stepNumber == 4 && $isLunas);
                    $isLocked = $stepNumber > $currentStep && !$isCompleted;
                @endphp

                <div class="flex flex-col items-center text-center w-12 sm:w-24">


                <!-- Step Circle M3 -->
                @php
                    $style = '';
                    if ($isActive) {
                        $style = 'background-color: #006E4F; color: #ffffff !important; box-shadow: 0 0 0 4px #9BF6CE;';
                    } elseif ($isCompleted && !$isActive) {
                        $style = 'background-color: #006E4F; color: #ffffff !important;';
                    } else {
                        $style = 'background-color: #EEF5F1; color: #707973; border: 1px solid #BFC9C2;';
                    }
                @endphp
                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-full flex items-center justify-center font-extrabold text-xs sm:text-sm transition-all duration-200 relative z-10"
                     style="{{ $style }}">
                    @if($isLocked && $stepNumber == 5)
                        <i class="fas fa-lock text-[10px] sm:text-xs"></i>
                    @elseif($isCompleted && !$isActive)
                        <i class="fas fa-check text-[10px] sm:text-xs text-white"></i>
                    @else
                        <span class="text-white font-bold">{{ $stepNumber }}</span>
                    @endif

                    @if($isActive)
                        <span class="absolute -bottom-1 w-2 h-2 rotate-45 rounded-xs" style="background-color: #006E4F;"></span>
                    @endif
                </div>

                <!-- Step Title -->
                <span @class([
                    'mt-2 sm:mt-2.5 text-[9px] sm:text-xs font-extrabold transition-colors block leading-tight px-1',
                    'text-emerald-900 font-black' => $isActive,
                    'text-slate-700' => $isCompleted && !$isActive,
                    'text-slate-400 opacity-75' => $isLocked,
                ])>
                    {{ $step['title'] }}
                </span>
                </div>
            @endforeach
        </div>
    </div>
</div>
