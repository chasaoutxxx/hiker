<?php

if (!function_exists('seoMeta')) {
    function seoMeta(string $title, string $description = '', string $image = '', string $url = ''): array
    {
        return [
            'title' => $title . ' - Gede Booking',
            'description' => $description ?: 'Platform booking tiket pendakian Gunung Gede Pangrango resmi. Pesan paket pendakian, sewa perlengkapan, dan jasa porter dari basecamp terpercaya.',
            'image' => $image ?: asset('storage/' . \App\Domain\Settings\Models\Setting::getValue('web_logo', '')),
            'url' => $url ?: request()->url(),
        ];
    }
}
