<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>E-Tiket {{ $booking->booking_code }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 0.8cm 1cm 1cm 1cm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1f2937;
            line-height: 1.4;
            font-size: 10.5px;
            margin: 0;
            padding: 0;
        }

        /* ─── HEADER BAND ─────────────────────────────────── */
        .header-band {
            background: #ffffff;
            border-bottom: 2px solid #0f172a;
            width: 100%;
            padding: 0;
            margin-bottom: 0;
        }
        .header-inner {
            width: 100%;
            border-collapse: collapse;
            padding: 12px 0 14px 0;
        }
        .header-inner td { border: none; vertical-align: middle; }
        .platform-name {
            font-size: 18px;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: -0.3px;
            display: block;
        }
        .platform-tagline {
            font-size: 8px;
            color: #475569;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            display: block;
            margin-top: 1px;
        }
        .header-title-cell { text-align: right; }
        .etiket-label {
            font-size: 9px;
            font-weight: 900;
            color: #475569;
            letter-spacing: 2px;
            text-transform: uppercase;
            display: block;
        }
        .etiket-type {
            font-size: 18px;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: 0.5px;
            display: block;
        }
        .issued-date {
            font-size: 7.5px;
            color: #64748b;
            display: block;
            margin-top: 2px;
        }

        /* ─── TICKET BODY CARD ────────────────────────────── */
        .ticket-body {
            border: 1px solid #cbd5e1;
            border-top: none;
            margin-bottom: 12px;
            overflow: hidden;
        }

        /* ─── TICKET TEAR LINE ────────────────────────────── */
        .tear-line {
            width: 100%;
            border-top: 2px dashed #cbd5e1;
            margin: 0;
            padding: 0;
        }

        /* ─── STATUS BAR ──────────────────────────────────── */
        .status-bar {
            width: 100%;
            padding: 6px 16px;
            border-collapse: collapse;
            background: #f8fafc;
        }
        .status-bar td { border: none; vertical-align: middle; padding: 0; }
        .booking-code-text {
            font-size: 13px;
            font-weight: 900;
            color: #0f172a;
            font-family: 'Courier New', monospace;
            letter-spacing: 1px;
        }
        .status-badge {
            display: inline-block;
            font-size: 8px;
            font-weight: bold;
            padding: 2px 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* ─── MAIN CONTENT ────────────────────────────────── */
        .content-area {
            padding: 12px 16px;
        }
        .layout-table {
            width: 100%;
            border-collapse: collapse;
        }
        .layout-col-left { width: 63%; vertical-align: top; padding-right: 16px; }
        .layout-col-right { width: 37%; vertical-align: top; }

        .section-title {
            font-size: 9.5px;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin: 0 0 7px 0;
            padding-bottom: 4px;
            border-bottom: 1.5px solid #cbd5e1;
        }
        .info-table { width: 100%; border-collapse: collapse; }
        .info-table td {
            padding: 4px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 9.5px;
        }
        .info-label { color: #64748b; font-weight: 500; width: 105px; }
        .info-value { color: #0f172a; font-weight: 700; }

        /* ─── QR TICKET CARD ──────────────────────────────── */
        .qr-card {
            border: 1px solid #cbd5e1;
            text-align: center;
            padding: 10px 8px;
            background: #ffffff;
        }
        .qr-card-title {
            font-size: 7.5px;
            font-weight: 900;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: block;
            margin-bottom: 6px;
        }
        .qr-wrapper {
            display: inline-block;
            padding: 5px;
            background: #fff;
            border: 1px solid #e2e8f0;
            margin-bottom: 5px;
        }
        .qr-wrapper svg { display: block; }
        .ticket-code-display {
            font-family: 'Courier New', monospace;
            font-size: 11px;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: 1.5px;
            display: block;
            margin: 4px 0 2px;
        }
        .qr-hint {
            font-size: 7.5px;
            color: #9ca3af;
            line-height: 1.3;
            display: block;
        }

        /* ─── MEMBERS TABLE ───────────────────────────────── */
        .members-section { margin-top: 12px; }
        .members-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .members-table th {
            background-color: #f8fafc;
            color: #0f172a;
            font-weight: 800;
            text-align: left;
            padding: 5px 10px;
            font-size: 8.5px;
            border: 1px solid #cbd5e1;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .members-table td {
            padding: 5px 10px;
            border: 1px solid #e2e8f0;
            font-size: 9px;
            vertical-align: middle;
        }
        .member-num { color: #64748b; font-weight: bold; margin-right: 4px; }
        .member-name { font-weight: bold; color: #0f172a; }
        .member-nik { color: #64748b; font-size: 8.5px; margin-left: 4px; }
        .leader-badge {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 7.5px;
            font-weight: bold;
            padding: 1px 5px;
            border: 1px solid #cbd5e1;
            margin-left: 4px;
            text-transform: uppercase;
        }

        /* ─── NOTICE BOX ──────────────────────────────────── */
        .notice-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #475569;
            padding: 8px 12px;
            margin-top: 12px;
        }
        .notice-title {
            font-weight: 900;
            color: #0f172a;
            font-size: 8.5px;
            margin-bottom: 3px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .notice-text { color: #475569; font-size: 8px; line-height: 1.5; }

        /* ─── FOOTER ──────────────────────────────────────── */
        .footer-band {
            background: #f1f5f9;
            border-top: 1px solid #e2e8f0;
            padding: 7px 16px;
            margin-top: 14px;
            width: 100%;
            border-collapse: collapse;
        }
        .footer-band td { border: none; padding: 0; vertical-align: middle; }
        .footer-left { font-size: 8px; color: #6b7280; }
        .footer-right { text-align: right; font-size: 8px; color: #9ca3af; }
    </style>
</head>
<body>
@php
    $webLogo   = \App\Domain\Settings\Models\Setting::getValue('web_logo');
    $siteName  = \App\Domain\Settings\Models\Setting::getValue('site_name', config('app.name', 'Gede Booking'));
    $hotline   = \App\Domain\Settings\Models\Setting::getValue('hotline', '');
    $supportEmail = \App\Domain\Settings\Models\Setting::getValue('support_email', '');

    $statusColors = [
        'confirmed'           => 'background:#000000; color:#ffffff;',
        'completed'           => 'background:#f1f5f9; color:#000000; border:1px solid #000000;',
        'pending'             => 'background:#f1f5f9; color:#334155; border:1px solid #cbd5e1;',
        'menunggu_konfirmasi' => 'background:#f1f5f9; color:#334155; border:1px solid #cbd5e1;',
        'ditolak'             => 'background:#f1f5f9; color:#334155; border:1px solid #cbd5e1;',
        'cancelled'           => 'background:#f1f5f9; color:#94a3b8;',
    ];
    $statusLabels = [
        'confirmed'           => 'LUNAS',
        'completed'           => 'SELESAI',
        'pending'             => 'MENUNGGU BAYAR',
        'menunggu_konfirmasi' => 'VERIFIKASI',
        'ditolak'             => 'DITOLAK',
        'cancelled'           => 'BATAL',
    ];
    $statusStyle = $statusColors[$booking->status] ?? 'background:#f3f4f6; color:#374151;';
    $statusLabel = $statusLabels[$booking->status] ?? strtoupper($booking->status);

    $groupTicket = $booking->tickets->first();
    $ticketCode  = $groupTicket ? $groupTicket->ticket_code : $booking->booking_code;

    // Data to encode in QR — booking UUID (must be raw UUID for scanner app compatibility)
    $qrData = $booking->uuid;

    // Barcode data — ticket code only (shorter = better for barcode)
    $barcodeData = $ticketCode;

    $checkout = $booking->check_out_date?->format('d M Y') ?? '-';
@endphp

{{-- ═══════════════════════════ HEADER ═══════════════════════════ --}}
<table class="header-inner header-band" width="100%">
    <tr>
        <td>
            <span class="platform-name">{{ $siteName }}</span>
            <span class="platform-tagline">Booking Pendakian · Gunung Gede</span>
        </td>
        <td class="header-title-cell">
            <span class="etiket-label">Dokumen Resmi</span>
            <span class="etiket-type">E-TIKET PENDAKIAN</span>
            <span class="issued-date">Diterbitkan: {{ now()->format('d M Y, H:i') }} WIB</span>
        </td>
    </tr>
</table>

{{-- ═════════════════════════ TICKET BODY ════════════════════════ --}}
<div class="ticket-body">

    {{-- Status bar --}}
    <table class="status-bar" width="100%">
        <tr>
            <td>
                <span style="font-size:8px; color:#6b7280; font-weight:600;">KODE BOOKING &nbsp;</span>
                <span class="booking-code-text">{{ $booking->booking_code }}</span>
            </td>
            <td style="text-align:right;">
                <span class="status-badge" style="{{ $statusStyle }}">{{ $statusLabel }}</span>
            </td>
        </tr>
    </table>

    <div class="tear-line"></div>

    {{-- Main two-column content --}}
    <div class="content-area">
        <table class="layout-table">
            <tr>
                {{-- LEFT: Booking details --}}
                <td class="layout-col-left">
                    <p class="section-title">Informasi Pendakian</p>
                    <table class="info-table">
                        <tr>
                            <td class="info-label">Basecamp</td>
                            <td class="info-value">{{ $booking->basecamp->name }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Jalur</td>
                            <td class="info-value">{{ $booking->basecamp->trail?->name ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Paket</td>
                            <td class="info-value">{{ $booking->package->name }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Tgl Naik</td>
                            <td class="info-value" style="color:#15803d;">{{ $booking->check_in_date->format('d M Y') }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Tgl Turun</td>
                            <td class="info-value">{{ $checkout }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Jml Peserta</td>
                            <td class="info-value">{{ $booking->total_participants }} Orang</td>
                        </tr>
                    </table>

                    <p class="section-title" style="margin-top:12px;">Identitas Ketua Kelompok</p>
                    @php $leader = $booking->members->where('is_leader', true)->first(); @endphp
                    @if($leader)
                    <table class="info-table">
                        <tr>
                            <td class="info-label">Nama</td>
                            <td class="info-value">{{ $leader->name }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">NIK</td>
                            <td class="info-value">{{ $leader->nik ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">No. Telepon</td>
                            <td class="info-value">{{ $leader->phone ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Kontak Darurat</td>
                            <td class="info-value">{{ $leader->emergency_contact_name ?? '-' }}
                                @if($leader->emergency_contact_phone)
                                    <span style="color:#6b7280;font-weight:500;">({{ $leader->emergency_contact_phone }})</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                    @endif
                </td>

                {{-- RIGHT: QR Code + Barcode --}}
                <td class="layout-col-right">
                    <div class="qr-card">
                        <span class="qr-card-title">Scan untuk Check-In</span>
                        <div class="qr-wrapper">
                            <img src="data:image/svg+xml;base64,{{ base64_encode(QrCode::size(130)->generate($qrData)) }}" width="130" height="130" />
                        </div>
                        <span class="ticket-code-display">{{ $ticketCode }}</span>
                        <span class="qr-hint">Tunjukkan kode ini kepada<br>petugas basecamp</span>
                    </div>
                </td>
            </tr>
        </table>

        {{-- Members Table --}}
        @if($booking->members->isNotEmpty())
        <div class="members-section">
            <p class="section-title">Daftar Anggota Kelompok ({{ $booking->members->count() }} Orang)</p>
            <table class="members-table">
                <thead>
                    <tr>
                        <th style="width:5%;">#</th>
                        <th style="width:35%;">Nama</th>
                        <th style="width:30%;">NIK</th>
                        <th style="width:30%;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($booking->members as $i => $member)
                    <tr style="{{ $loop->even ? 'background:#f9fafb;' : '' }}">
                        <td style="text-align:center; color:#9ca3af; font-weight:bold;">{{ $i + 1 }}</td>
                        <td>
                            <span class="member-name">{{ $member->name }}</span>
                            @if($member->is_leader)
                                <span class="leader-badge">Ketua</span>
                            @endif
                        </td>
                        <td style="font-family: monospace; font-size:8.5px;">{{ $member->nik ?? '-' }}</td>
                        <td style="font-size:8.5px; color:#6b7280;">
                            @if($member->is_leader)
                                Ketua Kelompok
                            @elseif(!$member->nik)
                                <span style="color:#d97706;">Isi saat check-in</span>
                            @else
                                Anggota
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        {{-- Notice --}}
        <div class="notice-box">
            <div class="notice-title">[PENTING] Perhatian Penting</div>
            <div class="notice-text">
                1. Seluruh anggota kelompok <strong>wajib membawa dokumen asli</strong> (KTP/KIA/Paspor) dan <strong>Surat Keterangan Sehat dari dokter</strong> saat check-in di basecamp.<br>
                2. Lakukan check-in <strong>tepat waktu</strong> sesuai tanggal pendakian yang tertera. Keterlambatan dapat membatalkan tiket.<br>
                3. Dilarang membuang sampah sembarangan. Sampah wajib dibawa turun ke basecamp (prinsip <em>Leave No Trace</em>).
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════ FOOTER ═══════════════════════════ --}}
<table class="footer-band" width="100%">
    <tr>
        <td class="footer-left">
            <strong style="color:#15803d;">{{ $siteName }}</strong>
            @if($hotline) &nbsp;|&nbsp; Telp: {{ $hotline }}@endif
            @if($supportEmail) &nbsp;|&nbsp; Email: {{ $supportEmail }}@endif
        </td>
        <td class="footer-right">
            E-Tiket resmi diterbitkan secara digital &nbsp;|&nbsp; © {{ date('Y') }} {{ $siteName }}
        </td>
    </tr>
</table>

</body>
</html>
