@extends('layouts.app')

@section('title', 'Regulasi & Panduan Pendaki Gunung Gede')

@section('meta_description', 'Peraturan umum, persyaratan dokumen, panduan check-in, etika lingkungan, sanksi, dan perlengkapan wajib untuk pendakian Gunung Gede.')

@section('content')
    <style>
        /* Fixed Tab Navigation (like basecamp detail) */
        .sticky-nav-container {
            position: fixed !important;
            top: 4rem !important;
            left: 0 !important;
            right: 0 !important;
            z-index: 91 !important;
        }

        /* Navigation Pills - Better Active State */
        .nav-pill {
            background: white !important;
            color: #475569 !important;
            border: 1px solid #e2e8f0 !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            transform: scale(1);
        }
        .nav-pill:active {
            transform: scale(0.95);
        }
        .nav-pill:hover {
            background: #f8fafc !important;
            color: #0f172a !important;
        }
        .nav-pill.active {
            background: #012d1d !important;
            color: white !important;
            border-color: #012d1d !important;
            box-shadow: 0 4px 6px -1px rgba(1, 45, 29, 0.2), 0 2px 4px -1px rgba(1, 45, 29, 0.1) !important;
        }

        /* Mobile Optimizations */
        @media (max-width: 640px) {
            /* Hide horizontal scrollbar on navigation */
            .scrollbar-none::-webkit-scrollbar {
                display: none;
            }
            .scrollbar-none {
                -ms-overflow-style: none;
                scrollbar-width: none;
                -webkit-overflow-scrolling: touch;
            }

            /* Better touch targets for nav pills */
            .nav-pill {
                min-height: 40px;
                font-size: 11px !important;
                padding: 0.65rem 1rem !important;
                white-space: nowrap;
            }

            /* Better icon sizing on mobile */
            .nav-pill i {
                font-size: 13px;
            }

            /* Active state more prominent on mobile */
            .nav-pill.active {
                box-shadow: 0 6px 10px -1px rgba(1, 45, 29, 0.3), 0 2px 4px -1px rgba(1, 45, 29, 0.15) !important;
            }

            /* Section cards - better mobile padding */
            .regulasi-card {
                padding: 1.25rem !important;
                
                margin-bottom: 1rem !important;
            }

            /* Icon badge - larger on mobile */
            .icon-badge {
                width: 2.75rem !important;
                height: 2.75rem !important;
            }
            .icon-badge i {
                font-size: 1rem !important;
            }

            /* Section title - better mobile sizing */
            .section-title {
                font-size: 0.9rem !important;
                line-height: 1.4;
            }
            .section-subtitle {
                font-size: 11px !important;
                line-height: 1.5;
                margin-top: 0.35rem !important;
            }

            /* List items - better mobile readability */
            .regulasi-item {
                padding: 0.85rem 0.75rem !important;
                font-size: 13px !important;
                line-height: 1.6;
                gap: 0.75rem !important;
            }
            .regulasi-item i {
                font-size: 15px !important;
                margin-top: 0.2rem;
            }

            /* Numbered steps - better mobile sizing */
            .step-number {
                width: 1.75rem !important;
                height: 1.75rem !important;
                font-size: 11px !important;
                margin-top: 0.2rem;
            }

            /* Perlengkapan grid - single column on small mobile */
            .perlengkapan-grid {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
<div class="hidden lg:block">
<x-page-header thin :breadcrumbs="[['Beranda', route('home')], ['Regulasi', null]]" />

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-[36px] lg:pt-6 pb-2">

    <!-- Navigation Pills (fixed) -->
    <div class="sticky-nav-container bg-white/90 backdrop-blur-md py-3 border-b border-gede-100">
        <div class="max-w-5xl mx-auto overflow-x-auto scrollbar-none">
            <div class="flex gap-2 min-w-max justify-start md:justify-center">
                <button type="button" id="pill-peraturan" onclick="scrollToSection('peraturan')" class="nav-pill active px-3 py-2 text-[10px] font-bold rounded-lg transition-all flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-gavel"></i> <span>Peraturan</span>
                </button>
                <button type="button" id="pill-dokumen" onclick="scrollToSection('dokumen')" class="nav-pill px-3 py-2 text-[10px] font-bold -lg transition-all flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-id-card"></i> <span>Dokumen</span>
                </button>
                <button type="button" id="pill-checkin" onclick="scrollToSection('checkin')" class="nav-pill px-3 py-2 text-[10px] font-bold rounded-lg transition-all flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-clipboard-check"></i> <span>Check-In</span>
                </button>
                <button type="button" id="pill-etika" onclick="scrollToSection('etika')" class="nav-pill px-3 py-2 text-[10px] font-bold rounded-lg transition-all flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-leaf"></i> <span>Etika</span>
                </button>
                <button type="button" id="pill-sanksi" onclick="scrollToSection('sanksi')" class="nav-pill px-3 py-2 text-[10px] font-bold rounded-lg transition-all flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-triangle-exclamation"></i> <span>Sanksi</span>
                </button>
                <button type="button" id="pill-perlengkapan" onclick="scrollToSection('perlengkapan')" class="nav-pill px-3 py-2 text-[10px] font-bold rounded-lg transition-all flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-hiking"></i> <span>Perlengkapan</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Peraturan Umum -->
    <section id="peraturan" class="mb-3 scroll-mt-20">
        <div class="dashboard-card rounded-2xl border-l-4 border-gede-700 p-4 sm:p-6 space-y-3">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 bg-gede-50 text-gede-700 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-gavel text-sm"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gede-700 font-outfit uppercase tracking-tight">Peraturan Umum Pendakian</h2>
                    <p class="text-[10px] text-slate-500 font-semibold mt-0.5">Ketentuan pokok yang wajib dipatuhi selama pendakian</p>
                </div>
            </div>
            
            @if(!empty($regulasi['peraturan_umum']))
                <ul class="space-y-2 text-sm text-slate-700">
                    @foreach(explode("\n", trim($regulasi['peraturan_umum'])) as $item)
                        @if(!empty(trim($item)))
                        <li class="flex items-start gap-2.5 bg-gede-50/30 py-2 px-3 rounded-lg border border-gede-100/50">
                            <i class="fa-solid fa-circle-check text-gede-700 text-sm mt-0.5 shrink-0"></i>
                            <span class="leading-relaxed">{{ trim($item) }}</span>
                        </li>
                        @endif
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-slate-500 italic">Belum ada peraturan umum yang ditetapkan.</p>
            @endif
        </div>
    </section>

    <!-- Persyaratan Dokumen -->
    <section id="dokumen" class="mb-3 scroll-mt-20">
        <div class="dashboard-card rounded-2xl border-l-4 border-gede-700 p-4 sm:p-6 space-y-3">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 bg-gede-50 text-gede-700 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-id-card text-sm"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gede-700 font-outfit uppercase tracking-tight">Persyaratan Dokumen & Kesehatan</h2>
                    <p class="text-[10px] text-slate-500 font-semibold mt-0.5">Dokumen wajib dan kondisi kesehatan yang diperlukan</p>
                </div>
            </div>
            
            @if(!empty($regulasi['persyaratan_dokumen']))
                <ul class="space-y-2 text-sm text-slate-700">
                    @foreach(explode("\n", trim($regulasi['persyaratan_dokumen'])) as $item)
                        @if(!empty(trim($item)))
                        <li class="flex items-start gap-2.5 bg-gede-50/30 py-2 px-3 rounded-lg border border-gede-100/50">
                            <i class="fa-solid fa-file-circle-check text-gede-700 text-sm mt-0.5 shrink-0"></i>
                            <span class="leading-relaxed">{{ trim($item) }}</span>
                        </li>
                        @endif
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-slate-500 italic">Belum ada persyaratan dokumen yang ditetapkan.</p>
            @endif
        </div>
    </section>

    <!-- Panduan Check-In -->
    <section id="checkin" class="mb-3 scroll-mt-20">
        <div class="dashboard-card rounded-2xl border-l-4 border-gede-700 p-4 sm:p-6 space-y-3">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 bg-gede-50 text-gede-700 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-clipboard-check text-sm"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gede-700 font-outfit uppercase tracking-tight">Panduan Check-In di Basecamp</h2>
                    <p class="text-[10px] text-slate-500 font-semibold mt-0.5">Prosedur verifikasi setibanya di basecamp tujuan</p>
                </div>
            </div>
            
            @if(!empty($regulasi['panduan_checkin']))
                <ol class="space-y-2 text-sm text-slate-700">
                    @php $step = 1; @endphp
                    @foreach(explode("\n", trim($regulasi['panduan_checkin'])) as $item)
                        @if(!empty(trim($item)))
                        <li class="flex items-start gap-2.5 bg-gede-50/30 py-2 px-3 rounded-lg border border-gede-100/50">
                            <span class="w-5 h-5 bg-gede-700 text-white text-[10px] font-bold  flex items-center justify-center shrink-0 mt-0.5">{{ $step++ }}</span>
                            <span class="leading-relaxed">{{ trim($item) }}</span>
                        </li>
                        @endif
                    @endforeach
                </ol>
            @else
                <p class="text-sm text-slate-500 italic">Belum ada panduan check-in yang ditetapkan.</p>
            @endif
        </div>
    </section>

    <!-- Etika Lingkungan -->
    <section id="etika" class="mb-3 scroll-mt-20">
        <div class="dashboard-card rounded-2xl border-l-4 border-gede-700 p-4 sm:p-6 space-y-3">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 bg-gede-50 text-gede-700 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-leaf text-sm"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gede-700 font-outfit uppercase tracking-tight">Etika & Kelestarian Lingkungan</h2>
                    <p class="text-[10px] text-slate-500 font-semibold mt-0.5">Prinsip dasar melestarikan alam selama pendakian</p>
                </div>
            </div>
            
            @if(!empty($regulasi['etika_lingkungan']))
                <ul class="space-y-2 text-sm text-slate-700">
                    @foreach(explode("\n", trim($regulasi['etika_lingkungan'])) as $item)
                        @if(!empty(trim($item)))
                        <li class="flex items-start gap-2.5 bg-gede-50/30 py-2 px-3 rounded-lg border border-gede-100/50">
                            <i class="fa-solid fa-seedling text-gede-700 text-sm mt-0.5 shrink-0"></i>
                            <span class="leading-relaxed">{{ trim($item) }}</span>
                        </li>
                        @endif
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-slate-500 italic">Belum ada etika lingkungan yang ditetapkan.</p>
            @endif
        </div>
    </section>

    <!-- Sanksi -->
    <section id="sanksi" class="mb-3 scroll-mt-20">
        <div class="dashboard-card rounded-2xl border-l-4 border-gede-700 p-4 sm:p-6 space-y-3">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 bg-gede-50 text-gede-700 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gede-700 font-outfit uppercase tracking-tight">Sanksi & Pelanggaran</h2>
                    <p class="text-[10px] text-slate-500 font-semibold mt-0.5">Konsekuensi hukum dan administratif bagi pelanggar</p>
                </div>
            </div>
            
            @if(!empty($regulasi['sanksi']))
                <ul class="space-y-2 text-sm text-slate-700">
                    @foreach(explode("\n", trim($regulasi['sanksi'])) as $item)
                        @if(!empty(trim($item)))
                        <li class="flex items-start gap-2.5 bg-gede-50/30 py-2 px-3 rounded-lg border border-gede-100/50">
                            <i class="fa-solid fa-ban text-gede-700 text-sm mt-0.5 shrink-0"></i>
                            <span class="leading-relaxed">{{ trim($item) }}</span>
                        </li>
                        @endif
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-slate-500 italic">Belum ada sanksi yang ditetapkan.</p>
            @endif
        </div>
    </section>

    <!-- Perlengkapan Wajib -->
    <section id="perlengkapan" class="mb-3 scroll-mt-20">
        <div class="dashboard-card rounded-2xl border-l-4 border-gede-700 p-4 sm:p-6 space-y-3">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 bg-gede-50 text-gede-700 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-hiking text-sm"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gede-700 font-outfit uppercase tracking-tight">Perlengkapan Wajib Dibawa</h2>
                    <p class="text-[10px] text-slate-500 font-semibold mt-0.5">Barang dan kelengkapan standar keselamatan pendakian</p>
                </div>
            </div>
            
            @if(!empty($regulasi['perlengkapan_wajib']))
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach(explode("\n", trim($regulasi['perlengkapan_wajib'])) as $item)
                        @if(!empty(trim($item)))
                        <div class="flex items-start gap-2.5 bg-gede-50/30 py-2 px-3 -lg border border-gede-100/50">
                            <i class="fa-solid fa-circle-check text-gede-700 text-sm mt-0.5 shrink-0"></i>
                            <span class="text-sm text-slate-700 leading-relaxed">{{ trim($item) }}</span>
                        </div>
                        @endif
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-500 italic">Belum ada perlengkapan wajib yang ditetapkan.</p>
            @endif
        </div>
    </section>

</div>

<script>
function scrollToSection(sectionId) {
    const element = document.getElementById(sectionId);
    if (element) {
        // Scroll to section with offset for fixed nav
        const offset = window.innerWidth < 768 ? 100 : 90;
        const elementPosition = element.getBoundingClientRect().top;
        const offsetPosition = elementPosition + window.pageYOffset - offset;
        
        window.scrollTo({
            top: offsetPosition,
            behavior: 'smooth'
        });
        
        // Immediately update active state on click
        updateActiveNav(sectionId);
    }
}

function updateActiveNav(currentSectionId) {
    const navButtons = document.querySelectorAll('.nav-pill');
    navButtons.forEach(btn => btn.classList.remove('active'));

    const activeBtn = document.getElementById('pill-' + currentSectionId);
    if (activeBtn) {
        activeBtn.classList.add('active');
        activeBtn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const sections = document.querySelectorAll('section[id]');
    const navButtons = document.querySelectorAll('.nav-pill');
    
    function highlightNav() {
        let currentSectionId = 'peraturan';
        
        sections.forEach(section => {
            const sectionTop = section.offsetTop;
            const offset = window.innerWidth < 768 ? 140 : 130;
            if (window.scrollY >= sectionTop - offset) {
                currentSectionId = section.getAttribute('id');
            }
        });

        updateActiveNav(currentSectionId);
    }

    // Throttle scroll event for better performance
    let scrollTimeout;
    window.addEventListener('scroll', function() {
        if (scrollTimeout) {
            window.cancelAnimationFrame(scrollTimeout);
        }
        scrollTimeout = window.requestAnimationFrame(function() {
            highlightNav();
        });
    });
    
    // Initial highlight
    highlightNav();
});
</script>
</div><!-- end desktop -->

<!-- ── MOBILE VIEW (< 1024px) ── -->
<div class="block lg:hidden bg-slate-50 min-h-screen pb-12">
    <!-- Header Banner -->
    <div class="bg-gede-600 text-white pt-5 pb-14 px-4">
        <p class="text-[9px] font-black text-white/70 uppercase tracking-widest mb-0.5">Panduan & Keselamatan</p>
        <h1 class="text-base font-black font-outfit leading-tight">Regulasi Pendakian</h1>
    </div>

    <!-- Accordion List -->
    <div class="px-4 -mt-8 space-y-3">
        <!-- Section 1: Peraturan Umum -->
        <div class="bg-white border border-slate-100 rounded-[8px] overflow-hidden shadow-sm">
            <button onclick="toggleMobileReg(1)" class="w-full text-left p-4 flex items-center justify-between gap-3 cursor-pointer hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-gede-500 focus:ring-inset transition">
                <h2 class="text-xs font-black font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-2">
                    <i class="fa-solid fa-gavel text-secondary"></i> Peraturan Umum
                </h2>
                <span id="mobile-reg-icon-1" class="text-slate-500 text-[10px] shrink-0 transition-transform duration-200 rotate-180">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </button>
            <div id="mobile-reg-content-1" class="px-4 pb-4 border-t border-slate-50 pt-3">
                @if(!empty($regulasi['peraturan_umum']))
                    <ul class="space-y-2 text-[10px] text-slate-600 font-medium">
                        @foreach(explode("\n", trim($regulasi['peraturan_umum'])) as $item)
                            @if(!empty(trim($item)))
                            <li class="flex items-start gap-2 bg-slate-50 p-2.5 rounded-[6px] border border-slate-100">
                                <i class="fa-solid fa-circle-check text-secondary text-xs shrink-0 mt-0.5"></i>
                                <span class="leading-relaxed">{{ trim($item) }}</span>
                            </li>
                            @endif
                        @endforeach
                    </ul>
                @else
                    <p class="text-[10px] text-slate-500">Belum ada data.</p>
                @endif
            </div>
        </div>

        <!-- Section 2: Persyaratan Dokumen -->
        <div class="bg-white border border-slate-100 rounded-[8px] overflow-hidden shadow-sm">
            <button onclick="toggleMobileReg(2)" class="w-full text-left p-4 flex items-center justify-between gap-3 cursor-pointer hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-gede-500 focus:ring-inset transition">
                <h2 class="text-xs font-black font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-2">
                    <i class="fa-solid fa-id-card text-secondary"></i> Dokumen &amp; Kesehatan
                </h2>
                <span id="mobile-reg-icon-2" class="text-slate-500 text-[10px] shrink-0 transition-transform duration-200">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </button>
            <div id="mobile-reg-content-2" class="px-4 pb-4 border-t border-slate-50 pt-3 hidden">
                @if(!empty($regulasi['persyaratan_dokumen']))
                    <ul class="space-y-2 text-[10px] text-slate-600 font-medium">
                        @foreach(explode("\n", trim($regulasi['persyaratan_dokumen'])) as $item)
                            @if(!empty(trim($item)))
                            <li class="flex items-start gap-2 bg-slate-50 p-2.5 rounded-[6px] border border-slate-100">
                                <i class="fa-solid fa-file-circle-check text-secondary text-xs shrink-0 mt-0.5"></i>
                                <span class="leading-relaxed">{{ trim($item) }}</span>
                            </li>
                            @endif
                        @endforeach
                    </ul>
                @else
                    <p class="text-[10px] text-slate-500">Belum ada data.</p>
                @endif
            </div>
        </div>

        <!-- Section 3: Panduan Check-In -->
        <div class="bg-white border border-slate-100 rounded-[8px] overflow-hidden shadow-sm">
            <button onclick="toggleMobileReg(3)" class="w-full text-left p-4 flex items-center justify-between gap-3 cursor-pointer hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-gede-500 focus:ring-inset transition">
                <h2 class="text-xs font-black font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-2">
                    <i class="fa-solid fa-clipboard-check text-secondary"></i> Panduan Check-In
                </h2>
                <span id="mobile-reg-icon-3" class="text-slate-500 text-[10px] shrink-0 transition-transform duration-200">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </button>
            <div id="mobile-reg-content-3" class="px-4 pb-4 border-t border-slate-50 pt-3 hidden">
                @if(!empty($regulasi['panduan_checkin']))
                    <ol class="space-y-2 text-[10px] text-slate-600 font-medium">
                        @php $mStep = 1; @endphp
                        @foreach(explode("\n", trim($regulasi['panduan_checkin'])) as $item)
                            @if(!empty(trim($item)))
                            <li class="flex items-start gap-2 bg-slate-50 p-2.5 rounded-[6px] border border-slate-100">
                                <span class="w-4 h-4 bg-gede-600 text-white text-[8px] font-black rounded-full flex items-center justify-center shrink-0 mt-0.5">{{ $mStep++ }}</span>
                                <span class="leading-relaxed">{{ trim($item) }}</span>
                            </li>
                            @endif
                        @endforeach
                    </ol>
                @else
                    <p class="text-[10px] text-slate-500">Belum ada data.</p>
                @endif
            </div>
        </div>

        <!-- Section 4: Etika Lingkungan -->
        <div class="bg-white border border-slate-100 rounded-[8px] overflow-hidden shadow-sm">
            <button onclick="toggleMobileReg(4)" class="w-full text-left p-4 flex items-center justify-between gap-3 cursor-pointer hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-gede-500 focus:ring-inset transition">
                <h2 class="text-xs font-black font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-2">
                    <i class="fa-solid fa-leaf text-secondary"></i> Etika Lingkungan
                </h2>
                <span id="mobile-reg-icon-4" class="text-slate-500 text-[10px] shrink-0 transition-transform duration-200">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </button>
            <div id="mobile-reg-content-4" class="px-4 pb-4 border-t border-slate-50 pt-3 hidden">
                @if(!empty($regulasi['etika_lingkungan']))
                    <ul class="space-y-2 text-[10px] text-slate-600 font-medium">
                        @foreach(explode("\n", trim($regulasi['etika_lingkungan'])) as $item)
                            @if(!empty(trim($item)))
                            <li class="flex items-start gap-2 bg-slate-50 p-2.5 rounded-[6px] border border-slate-100">
                                <i class="fa-solid fa-seedling text-secondary text-xs shrink-0 mt-0.5"></i>
                                <span class="leading-relaxed">{{ trim($item) }}</span>
                            </li>
                            @endif
                        @endforeach
                    </ul>
                @else
                    <p class="text-[10px] text-slate-500">Belum ada data.</p>
                @endif
            </div>
        </div>

        <!-- Section 5: Sanksi -->
        <div class="bg-white border border-slate-100 rounded-[8px] overflow-hidden shadow-sm">
            <button onclick="toggleMobileReg(5)" class="w-full text-left p-4 flex items-center justify-between gap-3 cursor-pointer hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-gede-500 focus:ring-inset transition">
                <h2 class="text-xs font-black font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-secondary"></i> Sanksi &amp; Denda
                </h2>
                <span id="mobile-reg-icon-5" class="text-slate-500 text-[10px] shrink-0 transition-transform duration-200">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </button>
            <div id="mobile-reg-content-5" class="px-4 pb-4 border-t border-slate-50 pt-3 hidden">
                @if(!empty($regulasi['sanksi']))
                    <ul class="space-y-2 text-[10px] text-slate-600 font-medium">
                        @foreach(explode("\n", trim($regulasi['sanksi'])) as $item)
                            @if(!empty(trim($item)))
                            <li class="flex items-start gap-2 bg-slate-50 p-2.5 rounded-[6px] border border-slate-100">
                                <i class="fa-solid fa-ban text-secondary text-xs shrink-0 mt-0.5"></i>
                                <span class="leading-relaxed">{{ trim($item) }}</span>
                            </li>
                            @endif
                        @endforeach
                    </ul>
                @else
                    <p class="text-[10px] text-slate-500">Belum ada data.</p>
                @endif
            </div>
        </div>

        <!-- Section 6: Perlengkapan Wajib -->
        <div class="bg-white border border-slate-100 rounded-[8px] overflow-hidden shadow-sm">
            <button onclick="toggleMobileReg(6)" class="w-full text-left p-4 flex items-center justify-between gap-3 cursor-pointer hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-gede-500 focus:ring-inset transition">
                <h2 class="text-xs font-black font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-2">
                    <i class="fa-solid fa-hiking text-secondary"></i> Perlengkapan Wajib
                </h2>
                <span id="mobile-reg-icon-6" class="text-slate-500 text-[10px] shrink-0 transition-transform duration-200">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </button>
            <div id="mobile-reg-content-6" class="px-4 pb-4 border-t border-slate-50 pt-3 hidden">
                @if(!empty($regulasi['perlengkapan_wajib']))
                    <div class="grid grid-cols-1 gap-2 text-[10px] text-slate-600 font-medium">
                        @foreach(explode("\n", trim($regulasi['perlengkapan_wajib'])) as $item)
                            @if(!empty(trim($item)))
                            <div class="flex items-start gap-2 bg-slate-50 p-2.5 rounded-[6px] border border-slate-100">
                                <i class="fa-solid fa-circle-check text-secondary text-xs shrink-0 mt-0.5"></i>
                                <span class="leading-relaxed">{{ trim($item) }}</span>
                            </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <p class="text-[10px] text-slate-500">Belum ada data.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    function toggleMobileReg(index) {
        const content = document.getElementById('mobile-reg-content-' + index);
        const icon = document.getElementById('mobile-reg-icon-' + index);
        if (content && icon) {
            content.classList.toggle('hidden');
            icon.classList.toggle('rotate-180');
        }
    }
</script>
@endsection
