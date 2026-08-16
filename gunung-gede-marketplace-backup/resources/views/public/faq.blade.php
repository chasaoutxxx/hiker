@extends('layouts.app')

@section('title', 'Tanya Jawab (FAQ) - GEDEBOOKING')

@section('meta_description', 'Temukan jawaban lengkap dan panduan mengenai prosedur registrasi pendakian, kesiapan fisik, peraturan mendaki, dan panduan keamanan Gunung Gede.')
@section('meta_keywords', 'faq gunung gede, cara booking tiket gede, aturan mendaki gede pangrango, tips keselamatan gede')

@section('json_ld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@type": "FAQPage",
    "mainEntity": [
        @foreach($faqs as $faq)
        {
            "@type": "Question",
            "name": {!! json_encode($faq->question) !!},
            "acceptedAnswer": {
                "@type": "Answer",
                "text": {!! json_encode(strip_tags($faq->answer)) !!}
            }
        }{{ !$loop->last ? ',' : '' }}
        @endforeach
    ]
}
</script>
@endsection

@section('content')
<div class="hidden lg:block">
<x-page-header thin :breadcrumbs="[['Beranda', route('home')], ['FAQ', null]]" />

<div class="max-w-3xl mx-auto px-4 pt-[48px] lg:pt-8 pb-16">
    <div class="space-y-4">
        @foreach($faqs as $index => $faq)
            <details class="group bg-white p-5 border border-slate-100 rounded-2xl shadow-sm transition-all duration-300 [&_summary::-webkit-details-marker]:hidden hover:border-gede-600/30" {{ $index === 0 ? 'open' : '' }}>
                <summary class="flex justify-between items-center cursor-pointer list-none m-0 focus:outline-none">
                    <h3 class="text-sm sm:text-base font-black font-outfit text-slate-800 group-open:text-gede-700 transition duration-150 pr-4">
                        {{ $faq->question }}
                    </h3>
                    <span class="transition duration-300 group-open:-rotate-180 text-slate-500 group-open:text-gede-600 text-sm flex-shrink-0">
                        <i class="fa-solid fa-chevron-down"></i>
                    </span>
                </summary>
                <div class="mt-4 text-slate-600 text-xs sm:text-sm leading-relaxed border-t border-slate-50 pt-4">
                    {{ $faq->answer }}
                </div>
            </details>
        @endforeach
    </div>

    @php
        $csContacts = \App\Domain\Settings\Models\AdminContact::where('type', 'whatsapp')->where('is_active', true)->where('is_cs_online', true)->get();
    @endphp
    @if($csContacts->isNotEmpty())
    <div class="mt-12 max-w-3xl mx-auto">
        <div class="bg-gede-50 border border-gede-200 rounded-2xl p-6 text-center">
            <div class="w-16 h-16 bg-gede-500  flex items-center justify-center mx-auto mb-4">
                <i class="fa-brands fa-whatsapp text-white text-2xl"></i>
            </div>
            <h3 class="font-black text-lg font-outfit text-gede-800 mb-2">Masih Punya Pertanyaan?</h3>
            <p class="text-sm text-gede-600 mb-5">Hubungi CS Online kami yang siap membantu</p>
            <div class="flex flex-wrap justify-center gap-3">
                @foreach($csContacts as $contact)
                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $contact->value) }}" target="_blank" class="inline-flex items-center gap-2 bg-white hover:bg-gede-100 border border-gede-200 text-gede-700 font-bold text-xs px-4 py-2.5 rounded-xl transition">
                    <i class="fa-brands fa-whatsapp"></i>
                    {{ $contact->label }}
                </a>
                @endforeach
            </div>
        </div>
    </div>
    @endif
</div>
</div>

<!-- ── MOBILE VIEW (< 1024px) ── -->
<div class="block lg:hidden bg-slate-50 min-h-screen pb-12">
    <!-- Header Banner -->
    <div class="bg-gede-600 text-white pt-6 pb-12 px-5">
        <p class="text-[10px] font-black text-white/80 uppercase tracking-widest mb-1">Pusat Bantuan</p>
        <h1 class="text-lg font-black font-outfit leading-tight">Tanya Jawab (FAQ)</h1>
        <p class="text-xs text-white/80 font-medium mt-1">Pertanyaan umum seputar pendaftaran &amp; pendakian Gunung Gede</p>
    </div>

    <!-- Accordion List -->
    <div class="px-4 -mt-6 space-y-3">
        @foreach($faqs as $index => $faq)
        <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-xs">
            <button onclick="toggleMobileFaq({{ $index }})" class="w-full text-left p-4 flex items-start justify-between gap-3 focus:outline-none">
                <h3 class="text-sm font-bold font-outfit text-slate-800 pr-2 leading-snug">
                    {{ $faq->question }}
                </h3>
                <span id="mobile-faq-icon-{{ $index }}" class="text-slate-400 text-xs shrink-0 transition-transform duration-200 {{ $index === 0 ? 'rotate-180' : '' }}">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </button>
            <div id="mobile-faq-content-{{ $index }}" class="px-4 pb-4 text-xs text-slate-600 leading-relaxed font-medium border-t border-slate-100 pt-3 {{ $index === 0 ? '' : 'hidden' }}">
                {{ $faq->answer }}
            </div>
        </div>
        @endforeach
    </div>

    <!-- Mobile CS Online -->
    @if($csContacts->isNotEmpty())
    <div class="px-4 mt-6">
        <div class="bg-teal-50/80 border border-teal-100 rounded-2xl p-5 text-center shadow-xs">
            <div class="w-10 h-10 bg-gede-600 text-white rounded-full flex items-center justify-center mx-auto mb-3 shadow-sm">
                <i class="fa-brands fa-whatsapp text-lg"></i>
            </div>
            <h3 class="text-xs font-black font-outfit text-slate-800 mb-1 uppercase tracking-wide">Masih Punya Pertanyaan?</h3>
            <p class="text-[11px] text-slate-500 font-bold mb-4">Layanan Customer Service kami aktif membantu Anda</p>
            <div class="flex flex-col gap-2">
                @foreach($csContacts as $contact)
                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $contact->value) }}" target="_blank" rel="noopener" class="w-full bg-white border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex items-center justify-center gap-2 shadow-2xs">
                    <i class="fa-brands fa-whatsapp text-emerald-600 text-base"></i>
                    {{ $contact->label }}
                </a>
                @endforeach
            </div>
        </div>
    </div>
    @endif
</div>

<script>
    function toggleMobileFaq(index) {
        const content = document.getElementById('mobile-faq-content-' + index);
        const icon = document.getElementById('mobile-faq-icon-' + index);
        if (content && icon) {
            content.classList.toggle('hidden');
            icon.classList.toggle('rotate-180');
        }
    }
</script>

@endsection
