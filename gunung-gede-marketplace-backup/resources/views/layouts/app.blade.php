<!DOCTYPE html>
<html lang="id" class="bg-gede-700">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Booking Tiket Basecamp Gunung Gede Pangrango') - Gede Booking</title>

    <!-- SEO Meta Tags -->
    <meta name="description" content="@yield('meta_description', 'Platform booking tiket pendakian Gunung Gede Pangrango.')">
    <meta name="keywords" content="@yield('meta_keywords', 'gunung gede, pendakian, booking tiket, basecamp, pangrango')">
    <meta name="author" content="Gede Booking">
    @php
        $isPrivate = request()->routeIs('admin.*', 'user.*', 'basecamp.*', 'booking.*', 'payment.*', 'login', 'register', 'password.*', 'verify.*');
        $isDummy = false;
        if (request()->routeIs('public.basecamp.show', 'trail.show')) {
            $slug = request()->route('slug');
            if ($slug && (str_contains($slug, 'dummy') || str_contains($slug, 'test'))) {
                $isDummy = true;
            }
        }
    @endphp

    @if($isPrivate || $isDummy)
        <meta name="robots" content="noindex, nofollow">
        {{-- Prevent mobile browser bfcache & HTTP cache for private/auth pages --}}
        <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, private, max-age=0">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">
    @elseif($__env->yieldContent('robots'))
        @yield('robots')
    @else
        <meta name="robots" content="index, follow">
    @endif

    @php
        $canonicalUrl = rtrim(config('app.url'), '/') . request()->getPathInfo();
        $ogImageSetting = \App\Domain\Settings\Models\Setting::getValue('og_image') ?: \App\Domain\Settings\Models\Setting::getValue('web_logo');
        $defaultOgImage = $ogImageSetting ? asset('storage/' . $ogImageSetting) : asset('favicon.png');
    @endphp
    <link rel="canonical" href="{{ $canonicalUrl }}">

    <!-- Favicon & Touch Icons -->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <!-- Open Graph -->
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ \App\Domain\Settings\Models\Setting::getValue('site_name', 'Gede Booking') }}">
    <meta property="og:title" content="@yield('og_title', ($__env->yieldContent('title') ?: 'Booking Tiket Basecamp Gunung Gede Pangrango') . ' - Gede Booking')">
    <meta property="og:description" content="@yield('og_description', $__env->yieldContent('meta_description', 'Platform booking tiket pendakian Gunung Gede Pangrango.'))">
    <meta property="og:image" content="@yield('og_image', $defaultOgImage)">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:type" content="@yield('og_type', 'website')">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', ($__env->yieldContent('title') ?: 'Booking Tiket Basecamp Gunung Gede Pangrango') . ' - Gede Booking')">
    <meta name="twitter:description" content="@yield('og_description', $__env->yieldContent('meta_description', 'Platform booking tiket pendakian Gunung Gede Pangrango.'))">

    <!-- JSON-LD Organization / LocalBusiness -->
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@type": "LocalBusiness",
        "name": "{{ \App\Domain\Settings\Models\Setting::getValue('site_name', 'Gede Booking') }}",
        "url": "{{ config('app.url') }}",
        "logo": "{{ asset('storage/' . (\App\Domain\Settings\Models\Setting::getValue('web_logo', ''))) }}",
        "description": "Platform booking tiket pendakian Gunung Gede Pangrango.",
        "areaServed": "Indonesia",
        "contactPoint": {
            "@type": "ContactPoint",
            "telephone": "+62",
            "contactType": "customer service"
        },
        "sameAs": [
            "{{ \App\Domain\Settings\Models\Setting::getValue('social_facebook', '#') }}",
            "{{ \App\Domain\Settings\Models\Setting::getValue('social_instagram', '#') }}"
        ]
    }
    </script>
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@type": "WebSite",
        "name": "{{ \App\Domain\Settings\Models\Setting::getValue('site_name', 'Gede Booking') }}",
        "url": "{{ config('app.url') }}",
        "potentialAction": {
            "@type": "SearchAction",
            "target": "{{ config('app.url') }}/basecamps?search={search_term_string}",
            "query-input": "required name=search_term_string"
        }
    }
    </script>
    @yield('json_ld')
    @yield('preload')

    <!-- Font Awesome Preloads -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/webfonts/fa-solid-900.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/webfonts/fa-brands-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/webfonts/fa-regular-400.woff2" as="font" type="font/woff2" crossorigin>

    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,400..700,0..1,0" />
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script>
    window.reviewFunctionsReady = true;
    function openReviewModal(bookingUuid, basecampName) {
        var form = document.getElementById('reviewForm');
        if (!form) return;
        form.action = '/dashboard/booking/' + bookingUuid + '/review';
        var nameEl = document.getElementById('modalBasecampName');
        if (nameEl) nameEl.textContent = basecampName;
        var ratingInput = document.getElementById('reviewRatingInput');
        if (ratingInput) ratingInput.value = 5;
        setRating(5);
        var commentEl = document.getElementById('comment');
        if (commentEl) commentEl.value = '';
        var modal = document.getElementById('reviewModal');
        if (modal) { modal.classList.remove('hidden'); document.body.style.overflow = 'hidden'; }
    }
    function closeReviewModal() {
        var modal = document.getElementById('reviewModal');
        if (modal) modal.classList.add('hidden');
        document.body.style.overflow = '';
    }
    function setRating(ratingValue) {
        var input = document.getElementById('reviewRatingInput');
        if (input) input.value = ratingValue;
        for (var i = 1; i <= 5; i++) {
            var el = document.getElementById('star-' + i);
            if (!el) continue;
            var icon = el.querySelector('i');
            if (icon) icon.className = i <= ratingValue ? 'fa-solid fa-star text-amber-500' : 'fa-regular fa-star text-slate-500';
        }
    }
    </script>

    <!-- Styles & Scripts via Vite (Pre-compiled Tailwind v4) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
    <style>
        /* Standalone Pure CSS Toggle Switch Component */
        .toggle-switch {
            position: relative;
            display: inline-flex;
            align-items: center;
            cursor: pointer;
            user-select: none;
            vertical-align: middle;
        }
        .toggle-switch-input {
            position: absolute !important;
            opacity: 0 !important;
            width: 0 !important;
            height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            pointer-events: none !important;
        }
        .toggle-switch-slider {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
            background-color: #cbd5e1;
            border-radius: 9999px !important;
            transition: background-color 0.25s ease-in-out;
            flex-shrink: 0;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.1);
        }
        .toggle-switch-slider::after {
            content: "" !important;
            position: absolute !important;
            top: 2px !important;
            left: 2px !important;
            width: 20px !important;
            height: 20px !important;
            background-color: #ffffff !important;
            border-radius: 9999px !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3) !important;
            transition: transform 0.25s ease-in-out !important;
        }
        .toggle-switch-input:checked + .toggle-switch-slider {
            background-color: #012D1D !important;
        }
        .toggle-switch-input:checked + .toggle-switch-slider::after {
            transform: translateX(20px) !important;
        }
        .toggle-switch-input:focus-visible + .toggle-switch-slider {
            outline: 2px solid #012D1D !important;
            outline-offset: 2px !important;
            box-shadow: 0 0 0 3px rgba(1, 45, 29, 0.2) !important;
        }

        /* Removed hardcoded main padding-top overrides to prevent white gap below mobile navbar */
        .card {
            background: #ffffff;
            border: 1px solid rgba(229, 231, 235, 0.7);
            
            padding: 24px;
            box-shadow: 0 4px 20px -2px rgba(1, 45, 29, 0.04), 0 2px 8px -1px rgba(1, 45, 29, 0.02);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hoverable:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        }
        .card-nopadding {
            padding: 0;
        }
        .card-divider {
            border: none;
            border-top: 1px solid rgba(229, 231, 235, 0.7);
            margin: 16px 0;
        }
        .card-inner {
            background: #f4fbf7;
            border: 1px solid #d0efdb;
            
            padding: 12px;
            box-shadow: inset 0 1px 2px rgba(1, 45, 29, 0.02);
        }
        html {
            scroll-padding-top: 5rem;
            scroll-behavior: smooth;
        }
        body {
            min-height: 100vh;
        }
        section[id], div[id], article[id], header[id] {
            scroll-margin-top: 8rem;
        }

        /* ── Standardized M3 Hover & Sticky Tab Rules ── */
        .trail-tab-bar, .trail-tab, .trail-tab span.num,
        .bc-tab-bar, .bc-tab, .bc-tab span.num,
        .mobile-tab-btn {
            border-radius: 0px !important;
        }

        .trail-tab, .nav-pill, .bc-tab, .sticky-tab-btn {
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Hovering sub-nav / sticky tabs: DO NOT turn background green; turn text YELLOW (#D97706 / #F59E0B) */
        .trail-tab:hover, .nav-pill:hover, .bc-tab:hover, .sticky-tab-btn:hover {
            color: #D97706 !important;
            background-color: transparent !important;
        }
        .trail-tab:hover span, .nav-pill:hover span, .bc-tab:hover span {
            color: #D97706 !important;
        }
        .trail-tab:hover span.num, .nav-pill:hover span.num {
            color: #D97706 !important;
            background-color: #FFFBEB !important;
            border-color: #FDE68A !important;
        }

        /* Active sticky tab: yellow text accent & bottom border */
        .trail-tab.active, .nav-pill.active, .bc-tab.active {
            color: #012D1D !important;
            border-bottom-color: #F59E0B !important;
        }
        .trail-tab.active span.num, .nav-pill.active span.num {
            color: #D97706 !important;
            background-color: #FEF3C7 !important;
            border-color: #FDE68A !important;
        }

        /* ── Skeleton Loading ── */
        .skeleton-pulse {
            background: linear-gradient(90deg, #e5e7eb 25%, #f3f4f6 50%, #e5e7eb 75%);
            background-size: 200% 100%;
            animation: skeleton-shimmer 1.5s ease-in-out infinite;
            
        }
        .skeleton-line {
            height: 0.75rem;
            margin-bottom: 0.5rem;
            width: 100%;
        }
        .skeleton-line:last-child { width: 60%; }
        .skeleton-line-sm { height: 0.5rem; width: 40%; margin-bottom: 0.5rem; }
        .skeleton-block {
            height: 8rem;
            width: 100%;
            margin-bottom: 0.75rem;
        }
        .skeleton-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            padding: 1rem;
        }
        @@keyframes skeleton-shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        
        /* CS Online Glow & Float Effect */
        @@keyframes pulse-cs {
            0% { box-shadow: 0 0 0 0 rgba(20, 83, 45, 0.5); }
            70% { box-shadow: 0 0 0 12px rgba(20, 83, 45, 0); }
            100% { box-shadow: 0 0 0 0 rgba(20, 83, 45, 0); }
        }
        @@keyframes float-up-down {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-4px); }
            100% { transform: translateY(0px); }
        }
        .btn-cs-glow {
            animation: pulse-cs 2s infinite, float-up-down 3s ease-in-out infinite;
        }
        @@keyframes announcement-pop {
            0% { transform: scale(0.9) translateY(20px); opacity: 0; }
            75% { transform: scale(1.02) translateY(-2px); opacity: 0.9; }
            100% { transform: scale(1) translateY(0); opacity: 1; }
        }
        .announcement-popup-active {
            animation: announcement-pop 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }
    </style>
    <!-- PWA Settings -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#012D1D">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="GGM Gede">
    <link rel="apple-touch-icon" href="{{ asset('icon-192.png') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('icon-192.png') }}" sizes="192x192" type="image/png">

    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ env('GOOGLE_ANALYTICS_ID', 'G-J8KM1C068L') }}"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '{{ env('GOOGLE_ANALYTICS_ID', 'G-J8KM1C068L') }}');
    </script>
</head>
<body class="bg-gede-50 text-gede-700 min-h-screen flex flex-col font-sans" style="border:0;">



    <!-- ═══════════════════════════════════════════════
         TOP NAVBAR — Clean & Professional
    ════════════════════════════════════════════════ -->
    <nav class="fixed inset-x-0 top-0 z-[90] bg-[#012d1d] text-white" style="box-shadow: 0 4px 16px rgba(1, 45, 29, 0.45), 0 1px 4px rgba(1, 45, 29, 0.25);">

        @php
            $webLogo  = \App\Domain\Settings\Models\Setting::getValue('web_logo');
            $siteName = \App\Domain\Settings\Models\Setting::getValue('site_name', 'Gede Pangrango');
            $parts      = explode(' ', trim($siteName), 2);
            $firstName  = $parts[0] ?? 'Gede';
            $secondName = $parts[1] ?? 'Pangrango';

            $headerCs = \Illuminate\Support\Facades\Cache::remember('header_cs_contact_v1', 3600, function() {
                return \App\Domain\Settings\Models\AdminContact::where('is_cs_online', true)->where('is_active', true)->first();
            });
            if ($headerCs) {
                $headerCsWa = preg_replace('/[^0-9]/', '', $headerCs->value);
                if (str_starts_with($headerCsWa, '0')) { $headerCsWa = '62' . substr($headerCsWa, 1); }
            }
        @endphp

        <!-- ── MOBILE NAVBAR (< 1024px) ── -->
        <div class="lg:hidden">
            <div class="px-4 flex items-center justify-between h-16 gap-3">

                <!-- Left: Logo + Brand -->
                <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0 hover:opacity-85 transition-opacity duration-200">
                    @if($webLogo)
                        <img src="{{ route('image.thumbnail', ['w' => 120, 'h' => 120, 'path' => $webLogo]) }}"
                             alt="{{ $siteName }}" width="48" height="48"
                             class="w-12 h-12 object-contain rounded-2xl shadow-md">
                    @else
                        <div class="w-12 h-12 bg-gradient-to-br from-gede-500 to-gede-600 rounded-2xl flex items-center justify-center shrink-0 shadow-md">
                            <i class="fa-solid fa-mountain text-white text-xl"></i>
                        </div>
                    @endif
                    <div class="flex flex-col leading-none">
                        <span class="text-base font-black text-white tracking-tight font-outfit uppercase">Gede<span class="text-[#fbbf24]">Booking</span></span>
                    </div>
                </a>

                <!-- Right: Action Buttons (Uniform Premium Circles) -->
                <div class="flex items-center gap-2 sm:gap-3">
                    @if($headerCs)
                    <a href="https://wa.me/{{ $headerCsWa }}" target="_blank" rel="noopener" style="border-radius: 9999px !important;"
                       class="relative flex items-center justify-center w-9 h-9 bg-emerald-600 hover:bg-emerald-500 border border-emerald-400/20 hover:border-emerald-400/50 transition-all duration-300 text-white shadow-sm overflow-hidden group" title="CS WhatsApp">
                        <div class="absolute inset-0 bg-white/10 translate-y-full group-hover:translate-y-0 transition-transform duration-300 ease-out"></div>
                        <div class="relative z-10 flex items-center justify-center">
                            <i class="fa-brands fa-whatsapp text-lg sm:text-[20px] drop-shadow-md group-hover:scale-110 transition-transform duration-300"></i>
                            <span class="absolute -top-0.5 -right-0.5 flex h-2 w-2">
                                <span style="border-radius: 9999px !important;" class="animate-ping absolute inline-flex h-full w-full bg-[#fcd34d] opacity-75"></span>
                                <span style="border-radius: 9999px !important;" class="relative inline-flex h-2 w-2 bg-[#fbbf24] border border-[#012D1D]"></span>
                            </span>
                        </div>
                    </a>
                    @endif
 
                    @auth
                        <!-- Logout -->
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" 
                                    style="border-radius: 9999px !important;"
                                    class="w-9 h-9 rounded-full border border-white/10 hover:border-rose-400 hover:bg-rose-500/20 text-white/80 hover:text-rose-300 transition flex items-center justify-center cursor-pointer p-0 bg-white/10" 
                                    title="Keluar">
                                <i class="fa-solid fa-right-from-bracket text-sm"></i>
                            </button>
                        </form>
                    @endauth
                </div>
            </div>
        </div>

        <!-- ── DESKTOP NAVBAR (>= 1024px) ── -->
        <div class="hidden lg:block bg-[#012D1D] text-white">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">

                    <!-- Left: Logo & Subtitle -->
                    <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0 group">
                        @if($webLogo)
                            <img src="{{ route('image.thumbnail', ['w' => 120, 'h' => 120, 'path' => $webLogo]) }}" alt="GEDEBOOKING" width="48" height="48" class="w-12 h-12 object-contain rounded-2xl shadow-md group-hover:scale-105 transition-transform duration-300">
                        @else
                            <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center shrink-0 shadow-md">
                                <i class="fa-solid fa-mountain text-white text-xl"></i>
                            </div>
                        @endif
                        <div class="flex flex-col leading-tight">
                            <span class="text-lg font-black tracking-tight text-white font-outfit uppercase">GEDE<span class="font-light text-[#fbbf24]">BOOKING</span></span>
                            <span class="text-[10px] font-semibold text-white/70 tracking-wide">Pendakian Gunung Gede Pangrango</span>
                        </div>
                    </a>

                    <!-- Center Navigation Menu -->
                    <div class="flex items-center gap-1.5 py-2">

                        <!-- Beranda -->
                        <a href="{{ route('home') }}" 
                           class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs transition-all duration-200 {{ request()->routeIs('home') ? 'bg-[#054330] text-white font-bold border border-emerald-500/30 shadow-inner' : 'text-white/80 font-medium hover:text-white hover:bg-white/10' }}">
                            <i class="fa-solid fa-house text-sm {{ request()->routeIs('home') ? 'text-amber-400 drop-shadow-xs' : 'text-white/70' }}"></i>
                            <span>Beranda</span>
                        </a>

                        <!-- Booking -->
                        <a href="{{ route('public.trails.index') }}" 
                           class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs transition-all duration-200 {{ request()->routeIs('public.trails.*') || request()->routeIs('public.trail.*') || request()->routeIs('booking.*') ? 'bg-[#054330] text-white font-bold border border-emerald-500/30 shadow-inner' : 'text-white/80 font-medium hover:text-white hover:bg-white/10' }}">
                            <i class="fa-solid fa-calendar-days text-sm {{ request()->routeIs('public.trails.*') || request()->routeIs('public.trail.*') || request()->routeIs('booking.*') ? 'text-amber-400 drop-shadow-xs' : 'text-white/70' }}"></i>
                            <span>Booking</span>
                        </a>

                        <!-- Basecamp -->
                        <a href="{{ route('public.basecamps.index') }}" 
                           class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs transition-all duration-200 {{ request()->routeIs('public.basecamps.*') ? 'bg-[#054330] text-white font-bold border border-emerald-500/30 shadow-inner' : 'text-white/80 font-medium hover:text-white hover:bg-white/10' }}">
                            <i class="fa-solid fa-tent text-sm {{ request()->routeIs('public.basecamps.*') ? 'text-amber-400 drop-shadow-xs' : 'text-white/70' }}"></i>
                            <span>Basecamp</span>
                        </a>

                        <!-- Regulasi -->
                        <a href="{{ route('regulasi') }}" 
                           class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs transition-all duration-200 {{ request()->routeIs('regulasi') ? 'bg-[#054330] text-white font-bold border border-emerald-500/30 shadow-inner' : 'text-white/80 font-medium hover:text-white hover:bg-white/10' }}">
                            <i class="fa-solid fa-scroll text-sm {{ request()->routeIs('regulasi') ? 'text-amber-400 drop-shadow-xs' : 'text-white/70' }}"></i>
                            <span>Regulasi</span>
                        </a>

                    </div>

                    <!-- Right Controls -->
                    <div class="flex items-center gap-3">

                        @if($headerCs)
                        <!-- Chat CS Pill Button with Premium Dropdown Card -->
                        <div class="relative" id="csDropdownContainer">
                            <!-- Pill Button -->
                            <button type="button" id="csDropdownBtn"
                                    class="text-white px-4 py-1.5 flex items-center gap-2.5 shadow-md transition-all duration-200 cursor-pointer hover:brightness-110 active:scale-[0.97]"
                                    style="border-radius: 9999px !important; background-color: #1A7A4A !important; border: 1px solid rgba(255,255,255,0.2) !important;">
                                <i class="fa-brands fa-whatsapp text-xl text-white"></i>
                                <div class="flex flex-col items-start leading-tight text-left">
                                    <span class="text-[12px] font-extrabold text-white tracking-wide">Chat CS</span>
                                    <span class="text-[10px] text-white/90 font-medium flex items-center gap-1">
                                        Online <span class="w-2 h-2 rounded-full inline-block" style="background-color: #34d399 !important; border-radius: 9999px !important;"></span>
                                    </span>
                                </div>
                                <i class="fa-solid fa-chevron-down text-[11px] text-white ml-0.5 transition-transform duration-200" id="csChevron"></i>
                            </button>

                            <!-- Premium Dropdown Card -->
                            <div id="csDropdownCard"
                                 class="absolute right-0 top-[calc(100%+12px)] w-[310px] bg-white border border-slate-200 overflow-hidden hidden"
                                 style="border-radius: 18px !important; background-color: #ffffff !important; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25), 0 10px 20px -5px rgba(0, 0, 0, 0.12) !important; z-index: 999999 !important; animation: fadeSlideDown 0.18s ease-out both;">

                                <!-- Header CS -->
                                <div class="flex items-center gap-3.5 px-5 pt-5 pb-4 border-b border-slate-100" style="background-color: #ffffff !important;">
                                    <div class="w-12 h-12 shrink-0 overflow-hidden flex items-center justify-center">
                                        <img src="{{ asset('images/cs-avatar.png') }}?v=3" alt="Customer Service" class="w-12 h-12 object-cover" style="border-radius: 9999px !important;">
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="font-extrabold text-slate-900 text-sm tracking-tight">Customer Service</span>
                                            <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2.5 py-0.5" style="border-radius: 9999px !important; background-color: #e8f5e9 !important; color: #1a7a4a !important;">
                                                <span class="w-2 h-2 rounded-full" style="background-color: #1a7a4a !important; border-radius: 9999px !important;"></span> Online
                                            </span>
                                        </div>
                                        <p class="text-[11px] font-medium text-slate-500 mt-0.5">Kami siap membantu Anda 👋</p>
                                    </div>
                                </div>

                                <!-- Info Rows (Monochrome Green Icons - No multi-color backgrounds) -->
                                <div class="px-5 py-4 space-y-4" style="background-color: #ffffff !important;">
                                    <div class="flex items-start gap-3.5">
                                        <div class="w-6 h-6 flex items-center justify-center shrink-0 mt-0.5">
                                            <i class="fa-solid fa-bolt text-base" style="color: #1a7a4a !important;"></i>
                                        </div>
                                        <div>
                                            <p class="text-[12px] font-extrabold text-slate-900 leading-tight">Respon cepat</p>
                                            <p class="text-[11px] font-medium text-slate-500 mt-0.5">Kami balas dalam ± 2 menit</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3.5">
                                        <div class="w-6 h-6 flex items-center justify-center shrink-0 mt-0.5">
                                            <i class="fa-regular fa-clock text-base" style="color: #1a7a4a !important;"></i>
                                        </div>
                                        <div>
                                            <p class="text-[12px] font-extrabold text-slate-900 leading-tight">Jam Layanan</p>
                                            <p class="text-[11px] font-medium text-slate-500 mt-0.5">08.00 - 21.00 WIB</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3.5">
                                        <div class="w-6 h-6 flex items-center justify-center shrink-0 mt-0.5">
                                            <i class="fa-regular fa-comment-dots text-base" style="color: #1a7a4a !important;"></i>
                                        </div>
                                        <div>
                                            <p class="text-[12px] font-extrabold text-slate-900 leading-tight">Layanan Kami</p>
                                            <p class="text-[11px] font-medium text-slate-500 mt-0.5">Booking, Informasi Jalur, Basecamp, dll</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- WhatsApp CTA Button -->
                                <div class="px-5 pb-5 pt-1" style="background-color: #ffffff !important;">
                                    <a href="https://wa.me/{{ $headerCsWa }}" target="_blank" rel="noopener"
                                       class="w-full font-bold py-3.5 px-4 flex items-center justify-center gap-2.5 text-xs transition-all shadow-md hover:brightness-110 active:scale-[0.98]"
                                       style="background-color: #1A7A4A !important; color: #ffffff !important; border-radius: 14px !important; display: flex !important; text-decoration: none !important;">
                                        <i class="fa-brands fa-whatsapp text-xl text-white"></i>
                                        <span class="text-white font-extrabold text-sm">Chat via WhatsApp</span>
                                    </a>
                                    <p class="text-center text-[10px] font-medium text-slate-400 mt-2.5">Klik untuk memulai percakapan</p>
                                </div>
                            </div>
                        </div>

                        <style>
                            @@keyframes fadeSlideDown {
                                from { opacity: 0; transform: translateY(-6px); }
                                to   { opacity: 1; transform: translateY(0); }
                            }
                        </style>
                        <script>
                            (function() {
                                const btn  = document.getElementById('csDropdownBtn');
                                const card = document.getElementById('csDropdownCard');
                                const chev = document.getElementById('csChevron');
                                if (!btn || !card) return;
                                let open = false;
                                function toggleDropdown(show) {
                                    open = show;
                                    card.classList.toggle('hidden', !show);
                                    card.style.animation = show ? 'fadeSlideDown 0.18s ease-out both' : '';
                                    chev.style.transform = show ? 'rotate(180deg)' : '';
                                }
                                btn.addEventListener('click', function(e) { e.stopPropagation(); toggleDropdown(!open); });
                                document.addEventListener('click', function(e) { if (open && !card.contains(e.target)) toggleDropdown(false); });
                                document.addEventListener('keydown', function(e) { if (e.key === 'Escape' && open) toggleDropdown(false); });
                            })();
                        </script>
                        @endif


                        @auth
                            <!-- Notifications -->
                            @php $unreadCount = auth()->user()->notifications()->unread()->count(); @endphp
                            <a href="{{ (auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('admin_basecamp')) ? route('basecamp.notifications') : route('user.notifications') }}" 
                               class="relative w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition"
                               title="Notifikasi">
                                <i class="fa-solid fa-bell text-sm"></i>
                                @if($unreadCount > 0)
                                <span class="absolute -top-1 -right-1 flex min-w-[15px] h-[15px]">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-600 opacity-75"></span>
                                    <span class="relative inline-flex w-full h-full bg-red-600 text-white text-[9px] font-bold rounded-full items-center justify-center px-0.5">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                                </span>
                                @endif
                            </a>

                            <!-- User Avatar -->
                            <a href="{{ auth()->user()->hasRole('super_admin') ? route('admin.dashboard') : (auth()->user()->hasRole('admin_basecamp') ? route('basecamp.dashboard') : route('user.index')) }}" 
                               class="w-8 h-8 rounded-full border border-white/30 hover:border-white/70 transition flex items-center justify-center bg-white/10 hover:bg-white/20"
                               title="Dashboard Profil">
                                <i class="fa-solid fa-user text-white text-sm"></i>
                            </a>

                            <!-- Logout -->
                            <form action="{{ route('logout') }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="w-8 h-8 rounded-full border border-white/20 hover:border-rose-400 hover:bg-rose-500/20 transition flex items-center justify-center text-white/80 hover:text-rose-300" title="Keluar">
                                    <i class="fa-solid fa-right-from-bracket text-sm"></i>
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="w-8 h-8 rounded-full border border-white/30 hover:border-white/70 bg-white/10 hover:bg-white/20 transition flex items-center justify-center text-white" title="Masuk">
                                <i class="fa-solid fa-circle-user text-base"></i>
                            </a>
                        @endauth

                    </div>
                </div>
            </div>
        </div>
        

    </nav>


    <!-- ═══════════════════════════════════════════════
         BOTTOM NAVIGATION — Mobile Only (Floating Design)
    ════════════════════════════════════════════════ -->


    <!-- ═══════════════════════════════════════════════
         M3 BOTTOM NAVIGATION — Mobile Only (5 Main Items)
    ════════════════════════════════════════════════ -->
    @if(!request()->routeIs('user.*') && !request()->routeIs('admin.*') && !request()->routeIs('basecamp.*') && !request()->routeIs('login') && !request()->routeIs('register'))
    @php
        $dynamicWhyUs = \App\Domain\WhyUs\Models\WhyUs::where('is_active', true)->orderBy('sort_order')->take(5)->get();
    @endphp
    
    @if($dynamicWhyUs->count() > 0)
    <div id="mobileTrustBanner" class="lg:hidden fixed inset-x-0 bg-gradient-to-r from-gede-600 to-emerald-600 border-t border-white/10 shadow-[0_-4px_15px_rgba(0,0,0,0.1)] overflow-hidden" style="z-index: 98; height: 32px; bottom: 64px; padding-bottom: env(safe-area-inset-bottom, 0px);">
        <div id="trustBannerTrack" class="relative w-full h-full flex items-center justify-center transition-all duration-500">
            <!-- Isi banner akan di-inject via JavaScript -->
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const trustMessages = [
            @foreach($dynamicWhyUs as $wu)
                '<i class="{{ $wu->icon ?? 'fa-solid fa-check-circle' }} text-amber-300 mr-2 drop-shadow-sm"></i> <span class="tracking-wide text-white">{{ addslashes($wu->title) }}</span>',
            @endforeach
        ];
        
        const track = document.getElementById('trustBannerTrack');
        if(!track || trustMessages.length === 0) return;
        
        let currentIndex = 0;
        
        function updateBanner() {
            track.style.opacity = '0';
            track.style.transform = 'translateY(10px)';
            
            setTimeout(() => {
                track.innerHTML = `<span class="text-[10.5px] text-white font-bold font-outfit truncate px-4 text-center w-full drop-shadow-sm">${trustMessages[currentIndex]}</span>`;
                track.style.opacity = '1';
                track.style.transform = 'translateY(0)';
                
                currentIndex = (currentIndex + 1) % trustMessages.length;
            }, 300);
        }
        
        updateBanner();
        
        if (trustMessages.length > 1) {
            setInterval(updateBanner, 6000);
        }
    });
    </script>
    @endif
    @endif

    <nav id="bottomNav" class="lg:hidden fixed inset-x-0 bottom-0 z-[99]">
        <div class="bg-white/95 backdrop-blur-md shadow-[0_-4px_20px_rgba(0,0,0,0.08)] border-t border-slate-200/80" style="padding-bottom:env(safe-area-inset-bottom,0px)">
            <div class="flex items-center justify-between h-[64px] px-1 max-w-md mx-auto">

                <!-- 1. Beranda -->
                <a href="{{ route('home') }}" 
                   class="flex-1 flex flex-col items-center justify-center w-full h-full gap-1 relative py-1.5 md3-tap-feedback {{ request()->routeIs('home') ? 'text-gede-600' : 'text-slate-500' }}">
                    <div class="w-12 h-7 rounded-full flex items-center justify-center transition-all duration-200 {{ request()->routeIs('home') ? 'bg-[#006E4F] text-amber-400 shadow-xs' : 'bg-transparent' }}">
                        <i class="fa-solid fa-house text-base {{ request()->routeIs('home') ? 'text-amber-400' : 'text-slate-500' }}"></i>
                    </div>
                    <span class="text-[10px] font-extrabold {{ request()->routeIs('home') ? 'text-emerald-900 font-black' : 'text-slate-600' }}">Beranda</span>
                </a>

                <!-- 2. Booking -->
                <a href="{{ route('public.trails.index') }}" 
                   class="flex-1 flex flex-col items-center justify-center w-full h-full gap-1 relative py-1.5 md3-tap-feedback {{ request()->routeIs('public.trails.*') || request()->routeIs('public.trail.*') || request()->routeIs('booking.*') ? 'text-gede-600' : 'text-slate-500' }}">
                    <div class="w-12 h-7 rounded-full flex items-center justify-center transition-all duration-200 {{ request()->routeIs('public.trails.*') || request()->routeIs('public.trail.*') || request()->routeIs('booking.*') ? 'bg-[#006E4F] text-amber-400 shadow-xs' : 'bg-transparent' }}">
                        <i class="fa-solid fa-calendar-days text-base {{ request()->routeIs('public.trails.*') || request()->routeIs('public.trail.*') || request()->routeIs('booking.*') ? 'text-amber-400' : 'text-slate-500' }}"></i>
                    </div>
                    <span class="text-[10px] font-extrabold {{ request()->routeIs('public.trails.*') || request()->routeIs('public.trail.*') || request()->routeIs('booking.*') ? 'text-emerald-900 font-black' : 'text-slate-600' }}">Booking</span>
                </a>

                <!-- 3. Basecamp -->
                <a href="{{ route('public.basecamps.index') }}" 
                   class="flex-1 flex flex-col items-center justify-center w-full h-full gap-1 relative py-1.5 md3-tap-feedback {{ request()->routeIs('public.basecamps.*') ? 'text-gede-600' : 'text-slate-500' }}">
                    <div class="w-12 h-7 rounded-full flex items-center justify-center transition-all duration-200 {{ request()->routeIs('public.basecamps.*') ? 'bg-[#006E4F] text-amber-400 shadow-xs' : 'bg-transparent' }}">
                        <i class="fa-solid fa-tent text-base {{ request()->routeIs('public.basecamps.*') ? 'text-amber-400' : 'text-slate-500' }}"></i>
                    </div>
                    <span class="text-[10px] font-extrabold {{ request()->routeIs('public.basecamps.*') ? 'text-emerald-900 font-black' : 'text-slate-600' }}">Basecamp</span>
                </a>

                <!-- 4. Notifikasi -->
                @auth
                    @php
                        $unreadNotifCount = auth()->user()->unreadNotifications()->count();
                        $notifUrl = (auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('admin_basecamp')) ? route('basecamp.notifications') : route('user.notifications');
                        $isNotifActive = request()->routeIs('user.notifications') || request()->routeIs('basecamp.notifications');
                    @endphp
                    <a href="{{ $notifUrl }}" 
                       class="flex-1 flex flex-col items-center justify-center w-full h-full gap-1 relative py-1.5 md3-tap-feedback {{ $isNotifActive ? 'text-gede-600' : 'text-slate-500' }}">
                        <div class="w-12 h-7 rounded-full flex items-center justify-center transition-all duration-200 relative {{ $isNotifActive ? 'bg-[#006E4F] text-amber-400 shadow-xs' : 'bg-transparent' }}">
                            <i class="fa-solid fa-bell text-base {{ $isNotifActive ? 'text-amber-400' : 'text-slate-500' }}"></i>
                            @if($unreadNotifCount > 0)
                                <span class="absolute top-0.5 right-2 flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-600 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-red-600 ring-2 ring-white"></span>
                                </span>
                            @endif
                        </div>
                        <span class="text-[10px] font-extrabold {{ $isNotifActive ? 'text-emerald-900 font-black' : 'text-slate-600' }}">Notifikasi</span>
                    </a>
                @else
                    <a href="{{ route('regulasi') }}" 
                       class="flex-1 flex flex-col items-center justify-center w-full h-full gap-1 relative py-1.5 md3-tap-feedback {{ request()->routeIs('regulasi') ? 'text-gede-600' : 'text-slate-500' }}">
                        <div class="w-12 h-7 rounded-full flex items-center justify-center transition-all duration-200 {{ request()->routeIs('regulasi') ? 'bg-[#006E4F] text-amber-400 shadow-xs' : 'bg-transparent' }}">
                            <i class="fa-solid fa-scroll text-base {{ request()->routeIs('regulasi') ? 'text-amber-400' : 'text-slate-500' }}"></i>
                        </div>
                        <span class="text-[10px] font-extrabold {{ request()->routeIs('regulasi') ? 'text-emerald-900 font-black' : 'text-slate-600' }}">Regulasi</span>
                    </a>
                @endauth

                <!-- 5. Profil / Auth -->
                @auth
                    @php
                        $profileUrl = auth()->user()->hasRole('super_admin') ? route('admin.dashboard') : (auth()->user()->hasRole('admin_basecamp') ? route('basecamp.dashboard') : route('user.profile'));
                        $isProfileActive = request()->routeIs('user.profile') || request()->routeIs('user.index') || request()->routeIs('basecamp.dashboard') || request()->routeIs('admin.dashboard');
                    @endphp
                    <a href="{{ $profileUrl }}" 
                       class="flex-1 flex flex-col items-center justify-center w-full h-full gap-1 relative py-1.5 md3-tap-feedback {{ $isProfileActive ? 'text-gede-600' : 'text-slate-500' }}">
                        <div class="w-12 h-7 rounded-full flex items-center justify-center transition-all duration-200 {{ $isProfileActive ? 'bg-[#006E4F] text-amber-400 shadow-xs' : 'bg-transparent' }}">
                            <i class="fa-solid fa-user text-base {{ $isProfileActive ? 'text-amber-400' : 'text-slate-500' }}"></i>
                        </div>
                        <span class="text-[10px] font-extrabold {{ $isProfileActive ? 'text-emerald-900 font-black' : 'text-slate-600' }}">Profil</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" 
                       class="flex-1 flex flex-col items-center justify-center w-full h-full gap-1 relative py-1.5 md3-tap-feedback {{ request()->routeIs('login') ? 'text-gede-600' : 'text-slate-500' }}">
                        <div class="w-12 h-7 rounded-full flex items-center justify-center transition-all duration-200 {{ request()->routeIs('login') ? 'bg-[#006E4F] text-amber-400 shadow-xs' : 'bg-transparent' }}">
                            <i class="fa-solid fa-right-to-bracket text-base {{ request()->routeIs('login') ? 'text-amber-400' : 'text-slate-500' }}"></i>
                        </div>
                        <span class="text-[10px] font-extrabold {{ request()->routeIs('login') ? 'text-emerald-900 font-black' : 'text-slate-600' }}">Masuk</span>
                    </a>
                @endauth

            </div>
        </div>
    </nav>
    
    <!-- Bottom Nav Always Visible — no auto-hide -->

    <!-- Bottom Navigation Styling & Interactions -->
    <style>
        /* Safe area padding for devices with notch/home indicator */
        @@media (max-width: 768px) {
            #bottomNav {
                padding-bottom: env(safe-area-inset-bottom, 0);
            }
        }
        /* Desktop - Hide bottom nav completely */
        @@media (min-width: 769px) {
            #bottomNav {
                display: none !important;
            }
        }
    </style>

    <!-- Main Content -->
    <main class="flex-grow pb-24 lg:pb-0 pt-16">
        @if(session('success'))
            <div class="max-w-5xl mx-auto px-4 mt-4">
                <x-alert type="success">{{ session('success') }}</x-alert>
            </div>
        @endif

        @if(session('error'))
            <div class="max-w-5xl mx-auto px-4 mt-4">
                <x-alert type="error">{{ session('error') }}</x-alert>
            </div>
        @endif

        @if(session('warning'))
            <div class="max-w-5xl mx-auto px-4 mt-4">
                <x-alert type="warning">{{ session('warning') }}</x-alert>
            </div>
        @endif

        @if(session('info'))
            <div class="max-w-5xl mx-auto px-4 mt-4">
                <x-alert type="info">{{ session('info') }}</x-alert>
            </div>
        @endif
        @yield('content')

        @php
            $showPlaystore = \App\Domain\Settings\Models\Setting::getValue('show_playstore_button', '0') == '1';
            $playstoreUrl = \App\Domain\Settings\Models\Setting::getValue('playstore_url', 'https://play.google.com/store');
        @endphp
        @if($showPlaystore)
        <!-- Mobile App Download Banner CTA above Footer -->
        <div class="lg:hidden px-4 mt-8 mb-4 text-center">
            <p style="font-size:14px;color:#1e293b;font-weight:800;margin-bottom:4px;line-height:1.4;font-family:'Outfit',sans-serif;">
                Untuk pengalaman yang lebih baik, Download Sekarang untuk Peta Offline, Booking Jalur, E-Tiket Pintar, Rekam Pendakian, dan Kalkulator Logistik!
            </p>
            <p style="font-size:11px;color:#64748b;font-weight:600;margin-bottom:12px;display:flex;align-items:center;justify-content:center;gap:4px;">
                Rating <span style="color:#fbbf24;">★★★★★</span>
            </p>
            

            <div style="display:flex;justify-content:center;">
                <a href="{{ $playstoreUrl }}" target="_blank" rel="noopener" class="inline-block transition hover:scale-[1.04] active:scale-[0.98]">
                    <img src="{{ asset('images/google-play-badge.png') }}" alt="Unduh di Google Play" style="height:56px;object-fit:contain;display:block;">
                </a>
            </div>

            <!-- Disclaimer Box -->
            <div style="margin-top:20px;max-width:540px;margin-left:auto;margin-right:auto;text-align:center;">
                <h5 style="font-size:12px;font-weight:800;color:#059669;margin:0 0 4px;text-transform:uppercase;font-family:'Outfit',sans-serif;letter-spacing:0.3px;line-height:1.4;">
                    Disclaimer: GEDE BOOKING BUKAN APLIKASI RESMI PEMERINTAH
                </h5>
                <p style="font-size:11px;color:#059669;margin:0;line-height:1.5;font-weight:500;opacity:0.85;">
                    Platform booking basecamp independen yang menawarkan jasa membantu pendaftaran, penyewaan alat, dan memberikan tempat istirahat untuk pendaki.
                </p>
            </div>
        </div>
        @endif
    </main>

    <!-- Footer -->
    <style>
        .custom-footer-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 32px;
        }
        .custom-footer-brand {
            grid-column: span 1;
        }
        @media (max-width: 767px) {
            .custom-footer-grid {
                gap: 16px !important;
            }
            .custom-footer-grid > div {
                margin-bottom: 4px !important;
            }
            .custom-footer-grid ul li {
                margin-bottom: 2px !important;
            }
        }
        @media (min-width: 480px) {
            .custom-footer-grid {
                grid-template-columns: 1fr 1fr;
            }
            .custom-footer-brand {
                grid-column: span 2;
            }
        }
        @media (min-width: 768px) {
            .custom-footer-grid {
                grid-template-columns: 2.2fr 1fr 1fr 1fr;
                gap: 48px;
            }
            .custom-footer-brand {
                grid-column: span 1;
            }
        }
    </style>
    <footer style="background-color:#012d1d;color:#fff;padding:48px 16px 24px;margin-top:64px;border-top:1px solid rgba(255,255,255,0.1);position:relative;overflow:hidden;font-family:'Plus Jakarta Sans',sans-serif;">
        <!-- Decorative blurred circles -->
        <div style="position:absolute;top:0;left:25%;width:380px;height:380px;background:rgba(13,148,136,0.06);border-radius:50%;filter:blur(80px);pointer-events:none;"></div>
        <div style="position:absolute;bottom:0;right:25%;width:320px;height:320px;background:rgba(251,191,36,0.04);border-radius:50%;filter:blur(80px);pointer-events:none;"></div>

        <div style="max-width:860px;margin:0 auto;position:relative;z-index:10;">
            <!-- Grid container -->
            <div class="custom-footer-grid" style="margin-bottom:40px;padding-bottom:40px;">
                
                <!-- Branding column -->
                <div class="custom-footer-brand" style="margin-bottom:16px;">
                    <span class="font-outfit uppercase font-black tracking-tight" style="font-size:24px;color:#fff;display:flex;align-items:center;margin-bottom:16px;">
                        @if(isset($webLogo) && $webLogo)
                            <img src="{{ route('image.thumbnail', ['w' => 120, 'h' => 120, 'path' => $webLogo]) }}" alt="Logo" width="48" height="48" style="width:48px;height:48px;object-fit:contain;margin-right:12px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.15);">
                        @else
                            <div style="width:48px;height:48px;background:#0d9488;display:flex;align-items:center;justify-content:center;margin-right:12px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.15);">
                                <i class="fa-solid fa-mountain text-white text-lg"></i>
                            </div>
                        @endif
                        Gede<span style="color:#fbbf24;">Booking</span>
                    </span>

                    <div style="display:flex;gap:10px;align-items:center;">
                        <a href="{{ \App\Domain\Settings\Models\Setting::getValue('social_facebook', '#') }}" target="_blank" rel="noopener" aria-label="Facebook" style="width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,0.06);color:#e2e8f0;display:flex;align-items:center;justify-content:center;text-decoration:none;transition:all 0.2s;" onmouseover="this.style.background='#0d9488';this.style.color='#fff';" onmouseout="this.style.background='rgba(255,255,255,0.06)';this.style.color='#e2e8f0';"><i class="fa-brands fa-facebook-f" style="font-size:14px;"></i></a>
                        <a href="{{ \App\Domain\Settings\Models\Setting::getValue('social_instagram', '#') }}" target="_blank" rel="noopener" aria-label="Instagram" style="width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,0.06);color:#e2e8f0;display:flex;align-items:center;justify-content:center;text-decoration:none;transition:all 0.2s;" onmouseover="this.style.background='#0d9488';this.style.color='#fff';" onmouseout="this.style.background='rgba(255,255,255,0.06)';this.style.color='#e2e8f0';"><i class="fa-brands fa-instagram" style="font-size:14px;"></i></a>
                        <a href="{{ \App\Domain\Settings\Models\Setting::getValue('social_youtube', '#') }}" target="_blank" rel="noopener" aria-label="YouTube" style="width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,0.06);color:#e2e8f0;display:flex;align-items:center;justify-content:center;text-decoration:none;transition:all 0.2s;" onmouseover="this.style.background='#0d9488';this.style.color='#fff';" onmouseout="this.style.background='rgba(255,255,255,0.06)';this.style.color='#e2e8f0';"><i class="fa-brands fa-youtube" style="font-size:14px;"></i></a>
                        <a href="{{ \App\Domain\Settings\Models\Setting::getValue('social_tiktok', '#') }}" target="_blank" rel="noopener" aria-label="TikTok" style="width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,0.06);color:#e2e8f0;display:flex;align-items:center;justify-content:center;text-decoration:none;transition:all 0.2s;" onmouseover="this.style.background='#0d9488';this.style.color='#fff';" onmouseout="this.style.background='rgba(255,255,255,0.06)';this.style.color='#e2e8f0';"><i class="fa-brands fa-tiktok" style="font-size:14px;"></i></a>
                    </div>
                    @php
                        $showPlaystore = \App\Domain\Settings\Models\Setting::getValue('show_playstore_button', '0') == '1';
                        $playstoreUrl = \App\Domain\Settings\Models\Setting::getValue('playstore_url', 'https://play.google.com/store');
                    @endphp
                    @if($showPlaystore)
                    <div class="hidden lg:block" style="margin-top:20px;">
                        <a href="{{ $playstoreUrl }}" target="_blank" rel="noopener" style="display:inline-block;transition:all 0.2s;" onmouseover="this.style.transform='scale(1.04)';" onmouseout="this.style.transform='scale(1)';">
                            <img src="{{ asset('images/google-play-badge.png') }}" alt="Get it on Google Play" style="height:50px;object-fit:contain;display:block;">
                        </a>
                    </div>
                    @endif
                </div>

                <!-- Navigasi Column -->
                <div style="margin-bottom:16px;">
                    <h4 style="font-size:11px;font-weight:900;color:#fbbf24;text-transform:uppercase;letter-spacing:0.1em;margin:0 0 16px;">Navigasi</h4>
                    <ul style="list-style:none;padding:0;margin:0;">
                        <li style="margin:0 0 8px 0;padding:0;line-height:1.5;"><a href="{{ route('home') }}" style="color:#cbd5e1;font-size:12px;font-weight:500;text-decoration:none;transition:all 0.2s;display:inline-block;padding:2px 0;" onmouseover="this.style.color='#fbbf24';this.style.paddingLeft='4px';" onmouseout="this.style.color='#cbd5e1';this.style.paddingLeft='0';">Beranda</a></li>
                        <li style="margin:0 0 8px 0;padding:0;line-height:1.5;"><a href="{{ route('public.basecamps.index') }}" style="color:#cbd5e1;font-size:12px;font-weight:500;text-decoration:none;transition:all 0.2s;display:inline-block;padding:2px 0;" onmouseover="this.style.color='#fbbf24';this.style.paddingLeft='4px';" onmouseout="this.style.color='#cbd5e1';this.style.paddingLeft='0';">Basecamp</a></li>
                        <li style="margin:0 0 8px 0;padding:0;line-height:1.5;"><a href="{{ route('public.trails.index') }}" style="color:#cbd5e1;font-size:12px;font-weight:500;text-decoration:none;transition:all 0.2s;display:inline-block;padding:2px 0;" onmouseover="this.style.color='#fbbf24';this.style.paddingLeft='4px';" onmouseout="this.style.color='#cbd5e1';this.style.paddingLeft='0';">Jalur Pendakian</a></li>
                        <li style="margin:0;padding:0;line-height:1.5;"><a href="{{ route('public.testimonials') }}" style="color:#cbd5e1;font-size:12px;font-weight:500;text-decoration:none;transition:all 0.2s;display:inline-block;padding:2px 0;" onmouseover="this.style.color='#fbbf24';this.style.paddingLeft='4px';" onmouseout="this.style.color='#cbd5e1';this.style.paddingLeft='0';">Testimoni</a></li>
                    </ul>
                </div>

                <!-- Basecamp Column -->
                @php
                    $footerTrails = \Illuminate\Support\Facades\Cache::remember('footer_trails_v1', 3600, function() {
                        return \App\Domain\Trail\Models\Trail::where('is_active', true)
                            ->orderBy('sort_order')
                            ->get(['id', 'name']);
                    });
                @endphp
                <div style="margin-bottom:16px;">
                    <h4 style="font-size:11px;font-weight:900;color:#fbbf24;text-transform:uppercase;letter-spacing:0.1em;margin:0 0 16px;">Basecamp</h4>
                    <ul style="list-style:none;padding:0;margin:0;">
                        @foreach($footerTrails as $index => $t)
                        <li style="margin:0 {{ $loop->last ? '' : '0 8px 0' }};padding:0;line-height:1.5;"><a href="{{ route('public.basecamps.index', ['trail' => $t->id]) }}" style="color:#cbd5e1;font-size:12px;font-weight:500;text-decoration:none;transition:all 0.2s;display:inline-block;padding:2px 0;" onmouseover="this.style.color='#fbbf24';this.style.paddingLeft='4px';" onmouseout="this.style.color='#cbd5e1';this.style.paddingLeft='0';">Basecamp {{ preg_replace('/^Jalur\s+/', '', $t->name) }}</a></li>
                        @endforeach
                    </ul>
                </div>

                <!-- Info Column -->
                <div style="margin-bottom:16px;">
                    <h4 style="font-size:11px;font-weight:900;color:#fbbf24;text-transform:uppercase;letter-spacing:0.1em;margin:0 0 16px;">Info</h4>
                    <ul style="list-style:none;padding:0;margin:0;">
                        <li style="margin:0 0 8px 0;padding:0;line-height:1.5;"><a href="#" onclick="openContactModal();return false;" style="color:#cbd5e1;font-size:12px;font-weight:500;text-decoration:none;transition:all 0.2s;display:inline-block;padding:2px 0;cursor:pointer;" onmouseover="this.style.color='#fbbf24';this.style.paddingLeft='4px';" onmouseout="this.style.color='#cbd5e1';this.style.paddingLeft='0';">Kontak</a></li>
                        <li style="margin:0 0 8px 0;padding:0;line-height:1.5;"><a href="{{ route('regulasi') }}" style="color:#cbd5e1;font-size:12px;font-weight:500;text-decoration:none;transition:all 0.2s;display:inline-block;padding:2px 0;" onmouseover="this.style.color='#fbbf24';this.style.paddingLeft='4px';" onmouseout="this.style.color='#cbd5e1';this.style.paddingLeft='0';">Regulasi & Panduan</a></li>
                        <li style="margin:0 0 8px 0;padding:0;line-height:1.5;"><a href="{{ route('faq') }}" style="color:#cbd5e1;font-size:12px;font-weight:500;text-decoration:none;transition:all 0.2s;display:inline-block;padding:2px 0;" onmouseover="this.style.color='#fbbf24';this.style.paddingLeft='4px';" onmouseout="this.style.color='#cbd5e1';this.style.paddingLeft='0';">FAQ</a></li>
                        <li style="margin:0 0 8px 0;padding:0;line-height:1.5;"><a href="{{ route('terms') }}" style="color:#cbd5e1;font-size:12px;font-weight:500;text-decoration:none;transition:all 0.2s;display:inline-block;padding:2px 0;" onmouseover="this.style.color='#fbbf24';this.style.paddingLeft='4px';" onmouseout="this.style.color='#cbd5e1';this.style.paddingLeft='0';">Syarat & Ketentuan</a></li>
                        <li style="margin:0;padding:0;line-height:1.5;"><a href="{{ route('privacy') }}" style="color:#cbd5e1;font-size:12px;font-weight:500;text-decoration:none;transition:all 0.2s;display:inline-block;padding:2px 0;" onmouseover="this.style.color='#fbbf24';this.style.paddingLeft='4px';" onmouseout="this.style.color='#cbd5e1';this.style.paddingLeft='0';">Kebijakan Privasi</a></li>
                    </ul>
                </div>

            </div>

            <!-- Bottom footer bar -->
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;font-size:11px;color:#94a3b8;gap:16px;border-top:1px solid rgba(255,255,255,0.05);padding-top:16px;margin-top:16px;">
                <p style="margin:0;">&copy; 2026 Gede Booking. Hak Cipta Dilindungi.</p>
            </div>
        </div>
    </footer>

    <!-- Contact Modal (footer popup) -->
    <div id="contactModal" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-950/70 backdrop-blur-md transition-opacity" onclick="closeContactModal()"></div>

        <div class="relative w-full max-w-md bg-white rounded-3xl shadow-2xl z-10 overflow-hidden flex flex-col max-h-[90vh] border border-slate-100 animate-in fade-in zoom-in-95 duration-200">
            <!-- Header CS -->
            <div class="p-5 flex justify-between items-center relative overflow-hidden text-white" style="background: linear-gradient(135deg, #012D1D 0%, #0D9488 100%);">
                <div class="absolute -right-8 -bottom-8 w-28 h-28 bg-teal-400/20 rounded-full blur-2xl pointer-events-none"></div>
                <div class="flex items-center gap-3.5 relative z-10">
                    <div class="w-11 h-11 rounded-2xl bg-white/15 backdrop-blur-md border border-white/20 flex items-center justify-center text-white text-xl shadow-inner shrink-0">
                        <i class="fa-solid fa-headset"></i>
                    </div>
                    <div class="text-left">
                        <h3 class="text-white text-base font-black uppercase tracking-wider leading-tight">Hubungi Kami</h3>
                        <p class="text-teal-100 text-xs font-medium mt-0.5">Kami siap membantu pendakian Anda 👋</p>
                    </div>
                </div>
                <button type="button" onclick="closeContactModal()" class="relative z-10 w-9 h-9 flex items-center justify-center rounded-full bg-white/15 hover:bg-white/30 text-white transition-all border-0 cursor-pointer shadow-xs active:scale-95">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Body CS Cards -->
            <div class="p-5 overflow-y-auto space-y-3.5 bg-slate-50/50">

                <!-- WhatsApp Card -->
                <div class="bg-white border border-emerald-200/80 rounded-2xl p-4 shadow-xs transition hover:shadow-md">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl shrink-0">
                                <i class="fa-brands fa-whatsapp"></i>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[10px] font-extrabold text-emerald-800 uppercase tracking-wider block">Phone / WhatsApp</span>
                                <span class="text-sm font-extrabold text-slate-900 block truncate">0852-2020-1113</span>
                            </div>
                        </div>
                        <a href="https://wa.me/6285220201113" target="_blank" rel="noopener"
                           class="bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-extrabold text-xs px-3.5 py-2 rounded-xl shadow-xs transition flex items-center gap-1.5 shrink-0 decoration-none">
                            <i class="fa-brands fa-whatsapp text-sm"></i> Chat WA
                        </a>
                    </div>
                </div>

                <!-- Email Card -->
                <div class="bg-white border border-sky-200/80 rounded-2xl p-4 shadow-xs transition hover:shadow-md">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center text-lg shrink-0">
                                <i class="fa-solid fa-envelope"></i>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[10px] font-extrabold text-sky-800 uppercase tracking-wider block">Email Resmi</span>
                                <span class="text-xs font-extrabold text-slate-900 block truncate">info@gedebooking.com</span>
                            </div>
                        </div>
                        <a href="mailto:info@gedebooking.com"
                           class="bg-sky-600 hover:bg-sky-700 active:scale-95 text-white font-extrabold text-xs px-3.5 py-2 rounded-xl shadow-xs transition flex items-center gap-1.5 shrink-0 decoration-none">
                            <i class="fa-solid fa-paper-plane text-xs"></i> Email
                        </a>
                    </div>
                </div>

                <!-- Alamat Card -->
                <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-xs">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-lg shrink-0 mt-0.5">
                            <i class="fa-solid fa-location-dot text-rose-600"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider block mb-0.5">Alamat Kantor / Basecamp</span>
                            <p class="text-xs text-slate-700 leading-relaxed font-medium">
                                {{ \App\Domain\Settings\Models\Setting::getValue('address', 'Kp. Rawabelut RT 01/RW 04, Cibadak, Sukaresmi, Cipanas, Cianjur, Jawa Barat 43254') }}
                            </p>
                            <a href="https://maps.google.com/?q={{ urlencode(\App\Domain\Settings\Models\Setting::getValue('address', 'Kp. Rawabelut RT 01/RW 04, Cibadak, Sukaresmi, Cipanas, Cianjur, Jawa Barat 43254')) }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1 text-[11px] font-bold text-gede-600 hover:text-gede-700 mt-2">
                                <i class="fa-solid fa-map-location-dot"></i> Buka Petunjuk Arah Google Maps <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                            </a>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer Badge -->
            <div class="px-5 py-3 bg-white border-t border-slate-100 flex items-center justify-center gap-2 text-slate-400 text-[11px] font-medium">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> CS GedeBooking Siap Membantu Anda
            </div>
        </div>
    </div>

    <script>
    function openContactModal() {
        var modal = document.getElementById('contactModal');
        if (modal) {
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
    }
    function closeContactModal() {
        var modal = document.getElementById('contactModal');
        if (modal) modal.classList.add('hidden');
        document.body.style.overflow = '';
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeContactModal();
    });
    </script>

    <script>
    function previewImage(input, previewId) {
        var preview = document.getElementById(previewId);
        if (!preview) return;
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        } else {
            preview.src = '';
            preview.classList.add('hidden');
        }
    }
    function previewMultipleImages(input, containerId) {
        var container = document.getElementById(containerId);
        if (!container) return;
        container.innerHTML = '';
        if (input.files) {
            for (var i = 0; i < input.files.length; i++) {
                (function(file) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        var wrapper = document.createElement('div');
                        wrapper.className = 'relative group  overflow-hidden border border-slate-100';
                        var img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'w-full h-24 object-cover';
                        wrapper.appendChild(img);
                        container.appendChild(wrapper);
                    };
                    reader.readAsDataURL(file);
                })(input.files[i]);
            }
        }
    }
    </script>



    <script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('[data-live-filter]').forEach(function(form) {
            var target = document.querySelector(form.getAttribute('data-live-filter'));
            if (!target) return;

            function doFilter(url) {
                var fetchUrl = url || form.action + '?' + new URLSearchParams(new FormData(form)).toString();
                fetch(fetchUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function(r) { return r.text(); })
                .then(function(html) {
                    target.innerHTML = html;
                    if (!url) {
                        history.replaceState(null, '', form.action + '?' + new URLSearchParams(new FormData(form)).toString());
                    }
                    hookPagination();
                })
                .catch(function() { window.location = fetchUrl; });
            }

            function hookPagination() {
                target.querySelectorAll('.pagination a, nav a[href*="page="]').forEach(function(a) {
                    a.addEventListener('click', function(e) {
                        e.preventDefault();
                        doFilter(this.href);
                    });
                });
            }

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                doFilter();
            });

            form.querySelectorAll('select').forEach(function(el) {
                el.addEventListener('change', function() { doFilter(); });
            });

            hookPagination();
        });
    });

    // Generic AJAX Pagination for pages without data-live-filter
    document.addEventListener('DOMContentLoaded', function() {
        document.addEventListener('click', function(e) {
            let link = e.target.closest('nav[aria-label="Pagination Navigation"] a');
            if (link && !link.closest('[data-live-filter]')) {
                e.preventDefault();
                
                let container = document.querySelector('.admin-main-col') || document.querySelector('main');
                if (container) {
                    container.style.opacity = '0.5';
                    container.style.pointerEvents = 'none';
                    
                    fetch(link.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(res => res.text())
                    .then(html => {
                        let doc = new DOMParser().parseFromString(html, 'text/html');
                        let newContainer = doc.querySelector('.admin-main-col') || doc.querySelector('main');
                        
                        if (newContainer) {
                            container.innerHTML = newContainer.innerHTML;
                            window.history.pushState(null, '', link.href);
                            
                            // Re-init Live Filters inside new content if any
                            document.querySelectorAll('[data-live-filter]').forEach(form => {
                                form.dispatchEvent(new Event('DOMContentLoaded')); // Or trigger manually if needed
                            });
                        }
                    })
                    .finally(() => {
                        container.style.opacity = '1';
                        container.style.pointerEvents = 'auto';
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    });
                }
            }
        });
    });
    </script>

    @auth
    @php
        $pusherActive = \App\Domain\Settings\Models\Setting::getValue('pusher_active', '0') === '1';
        $pusherKey = \App\Domain\Settings\Models\Setting::getValue('pusher_app_key', env('PUSHER_APP_KEY'));
        $pusherCluster = \App\Domain\Settings\Models\Setting::getValue('pusher_app_cluster', env('PUSHER_APP_CLUSTER', 'ap1'));
    @endphp
    <script>
    // Only run notification polling for authenticated users
    function pollUnread() {
        fetch('/api/v1/notifications/unread-count', {
            credentials: 'same-origin',
            headers: { 
                'Accept': 'application/json', 
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest'
            }
        }).then(r => {
            if (!r.ok) throw new Error('Unauthorized');
            return r.json();
        }).then(d => {
            const badge = document.getElementById('notifBadge');
            if (badge && d.data) {
                if (d.data.unread_count > 0) {
                    badge.textContent = d.data.unread_count > 9 ? '9+' : d.data.unread_count;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }
        }).catch(() => {
            // Silently fail if unauthorized or network error
        });
    }
    pollUnread();
    setInterval(pollUnread, 30000);

    @if($pusherActive && $pusherKey)
    (function() {
        var check = setInterval(function() {
            if (typeof Pusher !== 'undefined' && typeof Echo !== 'undefined') {
                clearInterval(check);
                try {
                    window.echoInstance = new Echo({
                        broadcaster: 'pusher',
                        key: '{{ $pusherKey }}',
                        cluster: '{{ $pusherCluster }}',
                        forceTLS: true,
                        encrypted: true,
                        authEndpoint: '/api/v1/broadcasting/auth',
                        auth: {
                            headers: { 
                                'X-CSRF-TOKEN': '{{ csrf_token() }}', 
                                'X-Requested-With': 'XMLHttpRequest' 
                            }
                        }
                    });
                    if (window.echoInstance) {
                        echoInstance.private('user.{{ auth()->id() }}')
                            .listen('.notification.received', function(e) {
                                var badge = document.getElementById('notifBadge');
                                if (badge) {
                                    badge.textContent = e.unreadCount > 99 ? '99+' : e.unreadCount;
                                    badge.classList.remove('hidden');
                                }
                            });
                    }
                } catch(e) {
                    console.warn('Echo init:', e);
                }
            }
        }, 200);
        setTimeout(function() { clearInterval(check); }, 10000);
    })();
    @endif
    </script>
    @endauth

    @stack('scripts')

    <!-- PWA Service Worker Registration -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then(reg => console.log('[PWA] Service Worker registered successfully!', reg))
                    .catch(err => console.error('[PWA] Service Worker registration failed:', err));
            });
        }

        // DYNAMIC MOBILE DASHBOARD SIDEBAR INJECTOR
        document.addEventListener('DOMContentLoaded', () => {
            if (window.innerWidth >= 1024) return;

            // Target the desktop sidebar container column
            const desktopSidebarCol = document.querySelector('.lg\\:col-span-1');
            if (!desktopSidebarCol) return;

            // Prevent duplicating if the page already has its own mobileSidebar
            let mobileSidebar = document.getElementById('mobileSidebar');
            if (!mobileSidebar) {
                mobileSidebar = document.createElement('div');
                mobileSidebar.id = 'mobileSidebar';
                mobileSidebar.className = 'hidden fixed inset-0 z-[95] lg:hidden';

                const backdrop = document.createElement('div');
                backdrop.className = 'absolute inset-0 bg-slate-950/40 backdrop-blur-sm';
                backdrop.onclick = () => mobileSidebar.classList.add('hidden');

                const drawer = document.createElement('div');
                drawer.className = 'absolute left-0 top-0 bottom-0 w-72 max-w-[85vw] overflow-y-auto bg-white shadow-2xl p-4 flex flex-col';

                // Close Button
                const closeBtnWrapper = document.createElement('div');
                closeBtnWrapper.className = 'flex justify-end mb-2';
                const closeBtn = document.createElement('button');
                closeBtn.className = 'w-8 h-8 flex items-center justify-center  hover:bg-slate-100 text-slate-500';
                closeBtn.innerHTML = '<i class="fa-solid fa-xmark text-lg"></i>';
                closeBtn.onclick = () => mobileSidebar.classList.add('hidden');
                closeBtnWrapper.appendChild(closeBtn);
                drawer.appendChild(closeBtnWrapper);

                // Clone Content
                const clonedSidebar = desktopSidebarCol.cloneNode(true);
                clonedSidebar.classList.remove('hidden', 'lg:block', 'lg:col-span-1');
                clonedSidebar.classList.add('block', 'w-full');
                drawer.appendChild(clonedSidebar);

                mobileSidebar.appendChild(backdrop);
                mobileSidebar.appendChild(drawer);
                document.body.appendChild(mobileSidebar);
            }

        });
    </script>

    {{-- bfcache Guard: force reload when page restored from Back-Forward Cache on mobile --}}
    @if($isPrivate)
    <script>
        // Mobile browsers (Safari iOS, Chrome Android) may serve pages from bfcache
        // even when Cache-Control: no-store is set. The pageshow event with
        // persisted=true means the page was restored from bfcache (not from server).
        // We force a full reload to ensure fresh data (bookings, stats, notifications).
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                // Page was restored from bfcache — force fresh server request
                window.location.reload();
            }
        });
    </script>
    @endif
</body>
</html>
