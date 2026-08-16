@extends('layouts.email')
@section('content')
<h2>Halo {{ $booking->user->name }},</h2>
<p>Pemesanan Anda telah diterima dengan kode <strong>{{ $booking->booking_code }}</strong>.</p>
<p>Detail pemesanan:</p>
<ul>
    <li>Basecamp: {{ $booking->basecamp->name }}</li>
    <li>Paket: {{ $booking->package->name }}</li>
    <li>Tanggal Check-in: {{ $booking->check_in_date->format('d M Y') }}</li>
    <li>Waktu Booking: {{ $booking->created_at->format('H:i') }} WIB</li>
    <li>Total Pembayaran: Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</li>
</ul>
<p>Silakan lakukan pembayaran melalui halaman pembayaran.</p>
<a href="{{ route('payment.show', $booking->uuid) }}">Bayar Sekarang</a>
@endsection
