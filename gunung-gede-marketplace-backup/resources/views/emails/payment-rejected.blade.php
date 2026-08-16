@extends('layouts.email')
@section('content')
<h2>Halo {{ $booking->user->name }},</h2>
<p>Pembayaran Anda untuk booking <strong>{{ $booking->booking_code }}</strong> ditolak.</p>
<p>Alasan: {{ $reason }}</p>
<p>Silakan hubungi admin untuk informasi lebih lanjut.</p>
<a href="{{ route('payment.show', $booking->uuid) }}">Coba Bayar Ulang</a>
@endsection
