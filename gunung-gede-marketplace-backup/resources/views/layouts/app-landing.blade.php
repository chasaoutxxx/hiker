<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>@yield('title', 'Gede Booking') - Gede Booking</title>
    <meta name="description" content="@yield('meta_description', 'Platform booking tiket pendakian Gunung Gede.')">
    <meta name="keywords" content="@yield('meta_keywords', 'gunung gede, pendakian, booking tiket, basecamp, pangrango')">
    <meta name="author" content="Gede Booking">
    <link rel="canonical" href="{{ request()->url() }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ \App\Domain\Settings\Models\Setting::getValue('site_name', 'Gede Booking') }}">
    <meta property="og:title" content="@yield('og_title')">
    <meta property="og:description" content="@yield('og_description')">
    <meta property="og:image" content="@yield('og_image', asset('storage/' . (\App\Domain\Settings\Models\Setting::getValue('og_image', ''))))">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:url" content="{{ request()->url() }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title')">
    <meta name="twitter:description" content="@yield('og_description')">
    @yield('json_ld')
    @yield('preload')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/webfonts/fa-solid-900.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/webfonts/fa-brands-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    <meta name="theme-color" content="#012D1D">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <style>
        html { scroll-behavior: smooth; }
        body { margin: 0; min-height: 100vh; background: #012d1d; color: white; font-family: 'Plus Jakarta Sans', sans-serif; }
        * { box-sizing: border-box; }
        a { color: inherit; text-decoration: none; }
        button, input, select, textarea { font-family: inherit; }
    </style>
</head>
<body>
    @yield('content')
    @stack('scripts')
    @yield('scripts')
</body>
</html>
