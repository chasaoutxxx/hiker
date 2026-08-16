<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Sertifikat Pendakian Digital - {{ $cert['certificate_number'] }}</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; padding: 0; font-family: 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif; }
        .page {
            width: 100%;
            min-height: 100vh;
            background: linear-gradient(135deg, #f9f6f0 0%, #f0ebe0 50%, #f9f6f0 100%);
            position: relative;
            overflow: hidden;
            padding: 50px 70px;
            box-sizing: border-box;
        }
        .outer-border {
            border: 4px solid #D4AF37;
            padding: 6px;
            position: relative;
            background: rgba(255,255,255,0.92);
            min-height: 80vh;
        }
        .inner-border {
            border: 1.5px solid #D4AF37;
            padding: 32px 40px;
            min-height: 75vh;
            position: relative;
        }

        /* Header */
        .header {
            text-align: center;
            margin-bottom: 24px;
        }
        .header-icon {
            font-size: 32px;
            color: #D4AF37;
            margin-bottom: 6px;
        }
        .header-org {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: #012D1D;
            font-weight: 700;
        }
        .header-title {
            font-size: 20px;
            font-weight: 800;
            color: #012D1D;
            letter-spacing: 3px;
            margin: 4px 0 2px;
        }
        .header-sub {
            font-size: 9px;
            color: #8b7355;
            letter-spacing: 1px;
        }
        .divider {
            width: 50%;
            height: 1px;
            background: linear-gradient(to right, transparent, #D4AF37, transparent);
            margin: 18px auto;
        }

        /* Body */
        .body { text-align: center; }
        .label-text {
            font-size: 10px;
            letter-spacing: 2px;
            color: #8b7355;
            font-weight: 600;
            text-transform: uppercase;
        }
        .generic-name {
            font-size: 28px;
            font-weight: 800;
            color: #012D1D;
            letter-spacing: 2px;
            margin: 8px 0 12px;
        }
        .achievement-text {
            font-size: 12px;
            color: #5c4e3a;
            line-height: 1.6;
        }
        .mountain-badge {
            display: inline-block;
            background: #CCFBF1;
            padding: 8px 24px;
            margin: 10px 0;
            font-size: 15px;
            font-weight: 800;
            color: #012D1D;
            letter-spacing: 1px;
        }
        .trail-date {
            font-size: 12px;
            color: #5c4e3a;
            font-weight: 600;
            margin: 4px 0;
        }
        .sub-divider {
            width: 30%;
            height: 1px;
            background: linear-gradient(to right, transparent, #D4AF37, transparent);
            margin: 18px auto;
        }

        /* Info row (3 columns) */
        .info-row {
            display: flex;
            justify-content: center;
            gap: 40px;
            margin: 18px 0;
        }
        .info-item {
            text-align: center;
            min-width: 100px;
        }
        .info-item .label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #8b7355;
            font-weight: 700;
        }
        .info-item .value {
            font-size: 13px;
            font-weight: 700;
            color: #012D1D;
            margin-top: 3px;
        }

        /* Bottom section: cert number + QR */
        .bottom-row {
            position: absolute;
            bottom: 32px;
            left: 40px;
            right: 40px;
        }
        .bottom-divider {
            width: 100%;
            height: 1px;
            background: linear-gradient(to right, transparent, #D4AF37, transparent);
            margin-bottom: 14px;
        }
        .bottom-content {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .cert-info-left {
            text-align: left;
        }
        .cert-info-left .cert-label {
            font-size: 8px;
            color: #8b7355;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .cert-info-left .cert-number {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 10px;
            font-weight: 700;
            color: #012D1D;
            margin-top: 2px;
        }
        .verified-badge {
            display: inline-block;
            background: #DCFCE7;
            color: #166534;
            font-size: 7.5px;
            font-weight: 800;
            letter-spacing: 0.5px;
            padding: 3px 8px;
            margin-top: 4px;
            text-transform: uppercase;
        }
        .qr-section {
            text-align: right;
        }
        .qr-image {
            width: 70px;
            height: 70px;
        }
        .qr-label {
            font-size: 6px;
            color: #8b7355;
            margin-top: 3px;
            text-align: center;
        }
        .footer-left {
            font-size: 7.5px;
            color: #8b7355;
            margin-top: 6px;
        }
        .footer-right {
            font-size: 7px;
            color: #999;
            margin-top: 3px;
        }
        .quote {
            font-size: 11px;
            color: #8b7355;
            font-style: italic;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="outer-border">
            <div class="inner-border">

                <div class="header">
                    <div class="header-icon">&#9733;</div>
                    <div class="header-org">Balai Besar TNGGP &bull; Gede Booking</div>
                    <div class="header-title">SERTIFIKAT RESMI PENDAKIAN</div>
                    <div class="header-sub">&mdash; Digital Summit Certificate &mdash;</div>
                </div>

                <div class="divider"></div>

                <div class="body">
                    <div class="label-text">Diberikan kepada</div>
                    <div class="generic-name">{{ $cert['display_name'] }}</div>
                    <div class="achievement-text">Atas keberhasilan mencapai puncak tertinggi</div>
                    <div class="mountain-badge">{{ $cert['mountain_name'] }} ({{ $cert['altitude'] }})</div>
                    <div class="trail-date">Jalur {{ $cert['trail_name'] }} &bull; {{ $cert['summit_date'] }}</div>

                    <div class="sub-divider"></div>

                    <div class="info-row">
                        <div class="info-item">
                            <div class="label">Tanggal Puncak</div>
                            <div class="value">{{ $cert['summit_date'] }}</div>
                        </div>
                        <div class="info-item">
                            <div class="label">Jumlah Pendaki</div>
                            <div class="value">{{ $cert['group_size'] }} Orang</div>
                        </div>
                        <div class="info-item">
                            <div class="label">Status</div>
                            <div class="value">{{ $cert['status'] }}</div>
                        </div>
                    </div>

                    <div class="quote">&ldquo;Menjaga kelestarian alam adalah tanggung jawab setiap pendaki&rdquo;</div>
                </div>

                <div class="bottom-row">
                    <div class="bottom-divider"></div>
                    <div class="bottom-content">
                        <div class="cert-info-left">
                            <div class="cert-label">Nomor Sertifikat</div>
                            <div class="cert-number">{{ $cert['certificate_number'] }}</div>
                            <div class="verified-badge">&#10003; Terverifikasi Resmi</div>
                            <div class="footer-left">Diterbitkan oleh Gede Booking &bull; TNGGP</div>
                            <div class="footer-right">Dicetak: {{ $cert['issued_at'] }}</div>
                        </div>
                        <div class="qr-section">
                            @if(!empty($qrBase64))
                                <img src="{{ $qrBase64 }}" alt="QR Code" class="qr-image" />
                            @else
                                <div style="width:70px;height:70px;border:1px solid #D4AF37;"></div>
                            @endif
                            <div class="qr-label">Scan untuk verifikasi</div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</body>
</html>