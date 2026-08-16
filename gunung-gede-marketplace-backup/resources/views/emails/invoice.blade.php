@extends('layouts.email')
@section('content')
<h2>Halo {{ $booking->user->name }},</h2>
<p>Invoice untuk booking <strong>{{ $booking->booking_code }}</strong> telah diterbitkan.</p>
<p>Detail pemesanan dapat dilihat melalui dashboard Anda.</p>
<a href="{{ route('user.invoice', $booking->uuid) }}">Lihat Invoice</a>
@endsection
