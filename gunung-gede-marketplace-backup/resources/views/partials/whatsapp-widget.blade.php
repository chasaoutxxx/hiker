@php
    $hotlineContact = \App\Domain\Settings\Models\AdminContact::where('type', 'whatsapp')->where('is_active', true)->where('is_hotline', true)->first();
    $csContacts = \App\Domain\Settings\Models\AdminContact::where('type', 'whatsapp')->where('is_active', true)->where('is_cs_online', true)->where('is_hotline', false)->get();
    $showWidget = $hotlineContact || $csContacts->isNotEmpty();
@endphp

@if($showWidget)
<div id="wa-widget" class="hidden lg:block fixed bottom-20 lg:bottom-6 right-4 lg:right-6 z-50 select-none">
    
    <!-- Speech Bubble (Floating helper text) -->
    <div id="wa-speech-bubble" onclick="toggleWAPopup()" class="absolute right-14 sm:right-16 bottom-1 bg-white text-slate-850 text-[11px] font-extrabold py-2.5 px-4 rounded-xl shadow-[0_8px_30px_rgba(0,0,0,0.12)] border border-slate-100 flex items-center gap-2 cursor-pointer hover:bg-slate-50 transition-all duration-300 select-none animate-bounce max-sm:max-w-[160px] max-sm:text-[10px]" style="box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);">
        <span class="relative flex h-2 w-2">
            <span class="animate-ping absolute inline-flex h-full w-full  bg-[#25D366] opacity-75"></span>
            <span class="relative inline-flex  h-2 w-2 bg-[#25D366]"></span>
        </span>
        <span>Tanya CS (Online)</span>
    </div>

    <!-- Floating Trigger Button -->
    <button type="button" onclick="toggleWAPopup()" id="wa-widget-btn" class="relative w-13 h-13 lg:w-14 lg:h-14 bg-gradient-to-tr from-[#128C7E] to-[#25D366] text-white rounded-full shadow-[0_8px_24px_rgba(37,211,102,0.35)] flex items-center justify-center transition-all duration-300 hover:scale-110 active:scale-95" style="width:52px;height:52px;" aria-label="WhatsApp CS">
        <i class="fa-brands fa-whatsapp text-2xl"></i>
        <!-- Pulsating agent dot indicator -->
        <span class="absolute top-0 right-0 flex h-3.5 w-3.5">
            <span class="animate-ping absolute inline-flex h-full w-full  bg-gede-300 opacity-75"></span>
            <span class="relative inline-flex  h-3.5 w-3.5 bg-gede-400 border-2 border-white"></span>
        </span>
    </button>

    <!-- Main Widget Card Popup -->
    <div id="wa-popup" class="absolute bottom-16 right-0 w-72 lg:w-80 bg-white rounded-2xl shadow-[0_15px_40px_rgba(0,0,0,0.18)] border border-slate-100 hidden overflow-hidden transition-all duration-300 ease-in-out" style="width:290px;max-width:calc(100vw - 2rem);">
        
        <!-- Header -->
        <div class="bg-gradient-to-r from-[#075E54] to-[#128C7E] text-white px-4.5 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-white/10 rounded-xl flex items-center justify-center shrink-0 border border-white/15">
                    <i class="fa-brands fa-whatsapp text-lg text-gede-300"></i>
                </div>
                <div>
                    <p class="font-black text-xs tracking-wide">CS Hub WhatsApp</p>
                    <p class="text-[9px] text-gede-100 flex items-center gap-1">
                        <span class="w-1.5 h-1.5 bg-[#25D366]  animate-pulse"></span>
                        <span>Aktif • Siap Melayani</span>
                    </p>
                </div>
            </div>
            <button type="button" onclick="toggleWAPopup()" class="text-white/70 hover:text-white text-lg font-bold w-7 h-7 flex items-center justify-center rounded-lg hover:bg-white/10 transition duration-200" aria-label="Tutup">&times;</button>
        </div>

        <!-- Chat Welcome Simulator Box -->
        <div class="p-3.5 bg-slate-100/50 border-b border-slate-150 relative" style="background-image: radial-gradient(rgba(0, 0, 0, 0.03) 1px, transparent 0); background-size: 10px 10px;">
            <div class="bg-white p-3 rounded-2xl rounded-tl-none shadow-sm max-w-[92%] text-[10.5px] text-slate-700 leading-relaxed relative border border-slate-100">
                <div class="absolute -right-2 top-0 w-0 h-0 border-t-[8px] border-t-white border-l-[8px] border-l-transparent"></div>
                Halo! Ada yang bisa kami bantu mengenai informasi basecamp atau booking tiket pendakian? 😊
                <span class="block text-[10px] text-slate-400 text-right mt-1.5 font-bold">Sekarang</span>
            </div>
        </div>

        <!-- Contacts List -->
        <div class="p-3 space-y-2.5 max-h-64 overflow-y-auto bg-white">
            @if($hotlineContact)
            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $hotlineContact->value) }}" target="_blank" class="flex items-center gap-3.5 p-3 rounded-xl bg-rose-50/50 hover:bg-rose-50 border border-rose-100 transition-all duration-200 group">
                <div class="w-9 h-9 bg-rose-500  flex items-center justify-center text-white font-bold text-xs shrink-0 shadow-md shadow-rose-500/10">
                     <i class="fa-solid fa-triangle-exclamation text-sm animate-pulse"></i>
                </div>
                <div class="min-w-0 flex-1">
                     <p class="text-[11px] font-black text-rose-800 uppercase tracking-wider">Hotline Darurat</p>
                     <p class="text-[10px] text-rose-600 font-bold mt-0.5 truncate">{{ $hotlineContact->label }}</p>
                </div>
                <i class="fa-solid fa-chevron-right text-[9px] text-rose-300 group-hover:text-rose-500 transition-transform duration-200 group-hover:translate-x-0.5"></i>
            </a>
            @endif

            @foreach($csContacts as $contact)
            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $contact->value) }}?text=Halo%20{{ urlencode($contact->label) }}%2C%20saya%20ingin%20bertanya" target="_blank" class="flex items-center gap-3.5 p-3 rounded-xl bg-slate-50/50 hover:bg-gede-50/50 border border-slate-100 hover:border-gede-100 transition-all duration-200 group">
                <div class="w-9 h-9 bg-gradient-to-br from-gede-600 to-[#25D366]  flex items-center justify-center text-white font-bold text-[10px] shrink-0 shadow-sm">
                     {{ strtoupper(substr($contact->label, 0, 2)) }}
                </div>
                <div class="min-w-0 flex-1">
                     <p class="text-[11px] font-black text-slate-800 group-hover:text-gede-700 transition-colors duration-200 truncate">{{ $contact->label }}</p>
                     <p class="text-[10px] text-slate-400 mt-0.5 flex items-center gap-1">
                         <span class="w-1.5 h-1.5 bg-[#25D366]  animate-ping"></span>
                         <span>Klik untuk chat</span>
                     </p>
                </div>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400 group-hover:text-gede-600 transition-transform duration-200 group-hover:translate-x-0.5"></i>
            </a>
            @endforeach
        </div>
    </div>
</div>

<script>
function toggleWAPopup() {
    const popup = document.getElementById('wa-popup');
    const bubble = document.getElementById('wa-speech-bubble');
    if (popup) popup.classList.toggle('hidden');
    // Hide the speech bubble permanently once clicked
    if (bubble) bubble.classList.add('hidden');
}

document.addEventListener('DOMContentLoaded', () => {
    // Hide the speech bubble automatically after 10 seconds to avoid blocking screen space
    setTimeout(() => {
        const bubble = document.getElementById('wa-speech-bubble');
        if (bubble) {
            bubble.style.transition = 'all 0.5s ease';
            bubble.style.opacity = '0';
            bubble.style.transform = 'translateY(10px)';
            setTimeout(() => {
                bubble.classList.add('hidden');
            }, 500);
        }
    }, 10000);
});

document.addEventListener('click', function(e) {
    const widget = document.getElementById('wa-widget');
    if (widget && !widget.contains(e.target)) {
        const popup = document.getElementById('wa-popup');
        if (popup && !popup.classList.contains('hidden')) {
            popup.classList.add('hidden');
        }
    }
});
</script>
@endif
