@extends('layouts.email')
@section('content')
<h2>Halo {{ $booking->user->name }},</h2>
<p>Refund untuk booking <strong>{{ $booking->booking_code }}</strong> telah diproses.</p>
<p>Nominal refund: <strong>Rp {{ number_format($booking->refund_amount, 0, ',', '.') }}</strong></p>
<p>Jika ada pertanyaan lebih lanjut, silakan hubungi tim CS kami.</p>
@endsection
