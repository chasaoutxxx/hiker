@extends('layouts.app')

@section('title', 'Pemesanan Berhasil - Gede Booking')

@section('content')
<style>
.success-wrap { min-height:calc(100vh - 4rem); background:#f0fdf4; display:flex; align-items:center; justify-content:center; padding:2rem 1rem; }
.success-card { background:#fff; border-radius:24px; box-shadow:0 12px 40px rgba(1,45,29,0.10),0 2px 8px rgba(0,0,0,0.04); width:100%; max-width:500px; overflow:hidden; }
.success-card-top { background:linear-gradient(135deg,#012D1D 0%,#014D33 60%,#0D9488 100%); padding:2.5rem 2rem 2rem; text-align:center; position:relative; overflow:hidden; }
.success-card-top::before { content:''; position:absolute; top:-40px; right:-40px; width:180px; height:180px; background:rgba(255,255,255,0.05); border-radius:50%; }
.success-card-top::after { content:''; position:absolute; bottom:-30px; left:-30px; width:140px; height:140px; background:rgba(13,148,136,0.15); border-radius:50%; filter:blur(20px); }
.success-check-ring { position:relative; z-index:2; width:72px; height:72px; background:rgba(255,255,255,0.15); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 1rem; border:2px solid rgba(255,255,255,0.3); }
.success-check-ring svg { width:36px; height:36px; stroke-dasharray:80; stroke-dashoffset:80; animation:check-draw 0.6s ease 0.3s forwards; }
@keyframes check-draw { to { stroke-dashoffset:0; } }
.success-card-body { padding:1.75rem 2rem 2rem; }
.success-detail-row { display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid #f1f5f9; }
.success-detail-row:last-child { border-bottom:none; }
.success-detail-label { font-size:10px; font-weight:800; color:#94a3b8; text-transform:uppercase; letter-spacing:0.07em; }
.success-detail-value { font-size:13px; font-weight:700; color:#1e293b; text-align:right; max-width:60%; }
.success-code { font-family:monospace; font-size:15px; color:#0D9488; font-weight:900; letter-spacing:0.05em; }
.success-actions { display:flex; flex-direction:column; gap:10px; margin-top:1.5rem; }
@media(min-width:480px) { .success-actions { flex-direction:row; } }
.success-btn-primary { flex:1; display:flex; align-items:center; justify-content:center; gap:8px; background:linear-gradient(135deg,#012D1D 0%,#014D33 100%); color:#fff; font-size:13px; font-weight:800; padding:12px 16px; border-radius:12px; text-decoration:none; transition:all 0.2s; box-shadow:0 4px 14px rgba(1,45,29,0.25); }
.success-btn-primary:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(1,45,29,0.35); color:#fff; }
.success-btn-secondary { flex:1; display:flex; align-items:center; justify-content:center; gap:8px; border:1.5px solid #e2e8f0; background:#fff; color:#374151; font-size:13px; font-weight:700; padding:12px 16px; border-radius:12px; text-decoration:none; transition:all 0.2s; }
.success-btn-secondary:hover { border-color:#014D33; color:#014D33; background:#f0fdf4; }
</style>

<div class="success-wrap">
    <div class="success-card">
        {{-- Animated success header --}}
        <div class="success-card-top">
            <div class="success-check-ring">
                <svg viewBox="0 0 50 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <polyline points="10,27 21,38 40,15" stroke="white" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <h1 style="font-size:1.5rem;font-weight:900;color:#fff;margin:0 0 0.4rem;position:relative;z-index:2;">Pemesanan Berhasil!</h1>
            <p style="font-size:12px;color:rgba(255,255,255,0.65);margin:0;position:relative;z-index:2;">
                Terima kasih telah memesan tiket basecamp Gunung Gede secara online.
            </p>
        </div>

        {{-- Booking details --}}
        <div class="success-card-body">
            <div style="background:#f0fdf4;border-radius:14px;padding:1rem 1.25rem;margin-bottom:1.25rem;border:1px solid #bbf7d0;">
                <div class="success-detail-row">
                    <span class="success-detail-label">Kode Booking</span>
                    <span class="success-code">{{ $booking->booking_code }}</span>
                </div>
                <div class="success-detail-row">
                    <span class="success-detail-label">Basecamp</span>
                    <span class="success-detail-value">{{ $booking->basecamp->name }}</span>
                </div>
                <div class="success-detail-row">
                    <span class="success-detail-label">Tanggal Pendakian</span>
                    <span class="success-detail-value">{{ $booking->check_in_date->format('d M Y') }}</span>
                </div>
                <div class="success-detail-row">
                    <span class="success-detail-label">Jumlah Pendaki</span>
                    <span class="success-detail-value">{{ $booking->members->count() }} Orang</span>
                </div>
                @if(($booking->cashback_used ?? 0) > 0)
                <div class="success-detail-row">
                    <span class="success-detail-label">Cashback Digunakan</span>
                    <span class="success-detail-value" style="color:#059669;font-weight:800;">-Rp {{ number_format($booking->cashback_used, 0, ',', '.') }}</span>
                </div>
                @endif
                <div class="success-detail-row" style="border-bottom:none;">
                    <span class="success-detail-label">Status Tiket</span>
                    @if(in_array($booking->status, ['lunas', 'completed', 'checked_in', 'confirmed']))
                        <span style="background:#dcfce7;color:#166534;font-size:10px;font-weight:800;padding:4px 12px;border-radius:100px;text-transform:uppercase;letter-spacing:0.05em;">
                            ✓ Lunas / Aktif
                        </span>
                    @elseif($booking->status === 'menunggu_konfirmasi')
                        <span style="background:#fef3c7;color:#92400e;font-size:10px;font-weight:800;padding:4px 12px;border-radius:100px;text-transform:uppercase;letter-spacing:0.05em;">
                            Menunggu Konfirmasi
                        </span>
                    @elseif($booking->status === 'ditolak' || $booking->status === 'cancelled')
                        <span style="background:#fee2e2;color:#b91c1c;font-size:10px;font-weight:800;padding:4px 12px;border-radius:100px;text-transform:uppercase;letter-spacing:0.05em;">
                            Dibatalkan
                        </span>
                    @else
                        <span style="background:#fef3c7;color:#92400e;font-size:10px;font-weight:800;padding:4px 12px;border-radius:100px;text-transform:uppercase;letter-spacing:0.05em;">
                            Menunggu Pembayaran
                        </span>
                    @endif
                </div>
            </div>

            @if(in_array($booking->status, ['pending', 'menunggu_konfirmasi']))
            <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:12px;padding:12px 14px;margin-bottom:1.25rem;display:flex;gap:10px;align-items:flex-start;">
                <i class="fa-solid fa-circle-info" style="color:#d97706;font-size:14px;margin-top:1px;flex-shrink:0;"></i>
                <p style="font-size:12px;color:#92400e;font-weight:500;margin:0;line-height:1.5;">
                    Pesanan Anda masih menunggu pembayaran.
                    @if($booking->status === 'menunggu_konfirmasi')
                        Bukti transfer sedang diverifikasi admin/basecamp.
                    @else
                        Silakan selesaikan pembayaran Anda di
                        <a href="{{ route('payment.show', $booking->uuid) }}" style="color:#b45309;font-weight:800;text-decoration:underline;">halaman pembayaran</a>.
                    @endif
                </p>
            </div>
            @endif

            <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:12px;padding:12px 14px;margin-bottom:1.25rem;display:flex;gap:10px;align-items:flex-start;">
                <i class="fa-solid fa-circle-info" style="color:#d97706;font-size:14px;margin-top:1px;flex-shrink:0;"></i>
                <p style="font-size:12px;color:#92400e;font-weight:500;margin:0;line-height:1.5;">
                    Simpan kode booking Anda. Tunjukkan e-tiket saat tiba di basecamp untuk proses check-in.
                </p>
            </div>

            <div class="success-actions">
                @if(in_array($booking->status, ['lunas', 'completed', 'checked_in', 'confirmed']))
                <a href="{{ route('user.ticket', $booking->uuid) }}" class="success-btn-primary">
                    <i class="fa-solid fa-ticket"></i> Lihat E-Tiket
                </a>
                @endif
                <a href="{{ route('user.index') }}" class="success-btn-secondary">
                    <i class="fa-solid fa-clock-rotate-left"></i> Riwayat Booking
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
