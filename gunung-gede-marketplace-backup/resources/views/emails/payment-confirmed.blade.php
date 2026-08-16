@extends('layouts.email')
@section('content')
<h2>Halo {{ $booking->user->name }},</h2>
<p>Pembayaran Anda untuk booking <strong>{{ $booking->booking_code }}</strong> telah dikonfirmasi.</p>
<p>E-Tiket Anda sudah tersedia. Silakan unduh melalui dashboard.</p>
<a href="{{ route('user.ticket', $booking->uuid) }}">Lihat Tiket</a>
@endsection
