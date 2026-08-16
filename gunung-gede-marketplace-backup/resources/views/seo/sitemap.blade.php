<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @php
        $baseUrl = rtrim(config('app.url'), '/');
    @endphp
    <url><loc>{{ $baseUrl }}</loc><priority>1.0</priority></url>
    <url><loc>{{ $baseUrl }}/basecamps</loc><priority>0.9</priority></url>
    <url><loc>{{ $baseUrl }}/trails</loc><priority>0.8</priority></url>

    <url><loc>{{ $baseUrl }}/faq</loc><priority>0.6</priority></url>
    <url><loc>{{ $baseUrl }}/testimonials</loc><priority>0.6</priority></url>
    <url><loc>{{ $baseUrl }}/tentang-kami</loc><priority>0.5</priority></url>
    <url><loc>{{ $baseUrl }}/syarat-ketentuan</loc><priority>0.3</priority></url>
    <url><loc>{{ $baseUrl }}/kebijakan-privasi</loc><priority>0.3</priority></url>
    <url><loc>{{ $baseUrl }}/regulasi-pendakian</loc><priority>0.3</priority></url>
    @foreach($trails as $trail)
    <url><loc>{{ $baseUrl }}/trail/{{ $trail->slug }}</loc><priority>0.7</priority><lastmod>{{ $trail->updated_at->tz('Asia/Jakarta')->toAtomString() }}</lastmod></url>
    @endforeach
    @foreach($basecamps as $bc)
    <url><loc>{{ $baseUrl }}/basecamp/{{ $bc->slug }}</loc><priority>0.8</priority><lastmod>{{ $bc->updated_at->tz('Asia/Jakarta')->toAtomString() }}</lastmod></url>
    @endforeach

</urlset>
