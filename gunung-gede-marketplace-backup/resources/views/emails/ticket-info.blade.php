@extends('layouts.email')
@section('content')
<h2>Halo {{ $booking->user->name }},</h2>
<p>E-Tiket untuk booking <strong>{{ $booking->booking_code }}</strong> sudah siap.</p>
<p>Silakan unduh e-tiket Anda melalui dashboard.</p>
<a href="{{ route('user.ticket', $booking->uuid) }}">Lihat Tiket</a>
@endsection
