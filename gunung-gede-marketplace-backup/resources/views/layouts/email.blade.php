<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? 'Gede Booking' }}</title>
    <style>
        /* Reset */
        body, table, td, p, a, li, blockquote {
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }
        table, td {
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }
        img {
            border: 0;
            height: auto;
            line-height: 100%;
            outline: none;
            text-decoration: none;
            -ms-interpolation-mode: bicubic;
        }
        body {
            margin: 0;
            padding: 0;
            width: 100% !important;
            height: 100% !important;
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#f4f7f6;font-family:'Segoe UI','Helvetica Neue',Arial,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f7f6;">
        <tr>
            <td align="center" style="padding:30px 15px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;">

                    <!-- Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg,#012D1D 0%,#0D9488 100%);border-radius:16px 16px 0 0;padding:30px 40px;text-align:center;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center">
                                        <img src="{{ config('app.url') }}/storage/{{ \App\Domain\Settings\Models\Setting::getValue('web_logo', '') }}" alt="Gede Booking" width="60" style="display:block;margin-bottom:12px;border-radius:12px;">
                                        <h1 style="color:#ffffff;font-size:22px;font-weight:800;margin:0;letter-spacing:-0.5px;">Gede Booking</h1>
                                        <p style="color:#CCFBF1;font-size:13px;margin:6px 0 0 0;opacity:0.9;">Platform Booking Pendakian Gunung Gede</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="background:#ffffff;padding:35px 40px;border-left:1px solid #e8f0ec;border-right:1px solid #e8f0ec;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="font-size:15px;line-height:1.7;color:#334155;">
                                        @yield('content')
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Divider -->
                    <tr>
                        <td style="padding:0 40px;background:#ffffff;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="border-top:1px dashed #d1d9d5;height:1px;line-height:1px;font-size:1px;">&nbsp;</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:linear-gradient(135deg,#012D1D 0%,#0D9488 100%);border-radius:0 0 16px 16px;padding:25px 40px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="font-size:12px;line-height:1.6;color:#CCFBF1;">
                                        <p style="margin:0 0 8px 0;font-weight:600;font-size:13px;">Gede Booking</p>
                                        <p style="margin:0 0 4px 0;opacity:0.8;">{{ \App\Domain\Settings\Models\Setting::getValue('address', 'Kp. Rawabelut RT 01/RW 04, Cibadak, Sukaresmi, Cipanas, Cianjur, Jawa Barat 43254') }}</p>
                                        <p style="margin:0 0 4px 0;opacity:0.8;">
                                            Email: <a href="mailto:info@gedebooking.com" style="color:#CCFBF1;text-decoration:underline;">info@gedebooking.com</a> &nbsp;|&nbsp; <a href="mailto:gedebooking@gmail.com" style="color:#CCFBF1;text-decoration:underline;">gedebooking@gmail.com</a>
                                        </p>
                                        <p style="margin:0 0 12px 0;font-size:11px;opacity:0.7;">&copy; {{ date('Y') }} Gede Booking. All rights reserved.</p>
                                        <p style="margin:0;font-size:10px;opacity:0.5;">Email ini dikirim secara otomatis. Harap tidak membalas email ini.</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
