<?php

namespace App\Helpers;

use App\Domain\Auth\Models\User;
use App\Domain\Booking\Models\Booking;
use App\Domain\Notification\Models\Notification;
use App\Domain\Settings\Models\Setting;
use App\Events\NotificationBroadcast;
use App\Jobs\SendTelegramMessage;
use App\Jobs\SendWhatsAppMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\BookingCreatedMail;
use App\Mail\PaymentConfirmedMail;
use App\Mail\RefundProcessedMail;

class NotificationHelper
{
    private static function fmtRp($amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    /**
     * Detail booking UNTUK ADMIN — lengkap dengan harga & info pendaki
     */
    private static function bookingDetailAdmin(Booking $booking): string
    {
        $user     = $booking->user;
        $parts    = $booking->total_participants;

        $detail = "━━━━━━━━━━━━━━━━━━━━━━\n"
            . "👤 Pendaki  : {$user->name}\n"
            . "📞 Telp     : {$user->phone}\n"
            . "📧 Email    : {$user->email}\n"
            . "━━━━━━━━━━━━━━━━━━━━━━\n"
            . "📌 Kode     : {$booking->booking_code}\n"
            . "🏕️ Basecamp : {$booking->basecamp->name}\n"
            . "🎒 Paket    : {$booking->package->name}\n"
            . "📅 Tgl Naik : {$booking->check_in_date->format('d M Y')}\n"
            . "👥 Peserta  : {$parts} orang\n";

        $ppn = $booking->ppn_amount ?? 0;
        $detail .= "── Pembayaran ─────────\n"
            . "💰 Subtotal : " . self::fmtRp($booking->subtotal) . "\n";
        if ($ppn > 0) {
            $detail .= "🧾 PPN      : " . self::fmtRp($ppn) . "\n";
        }
        $detail .= "💵 TOTAL    : *" . self::fmtRp($booking->total_amount) . "*\n"
            . "━━━━━━━━━━━━━━━━━━━━━━\n";

        if ($booking->notes) {
            $detail .= "📝 Catatan  : {$booking->notes}\n";
        }

        return $detail;
    }

    /**
     * Detail booking UNTUK USER — tanpa harga, hanya info perjalanan
     */
    private static function bookingDetailUser(Booking $booking): string
    {
        $parts    = $booking->total_participants;

        $detail = "━━━━━━━━━━━━━━━━━━━━━━\n"
            . "📌 Kode Booking : {$booking->booking_code}\n"
            . "🏕️ Basecamp     : {$booking->basecamp->name}\n"
            . "🎒 Paket        : {$booking->package->name}\n"
            . "📅 Tanggal Naik : {$booking->check_in_date->format('d M Y')}\n"
            . "👥 Peserta      : {$parts} orang\n"
            . "━━━━━━━━━━━━━━━━━━━━━━\n";

        if ($booking->notes) {
            $detail .= "📝 Catatan      : {$booking->notes}\n";
        }

        return $detail;
    }

    /**
     * Ringkasan booking untuk WA ke user — satu blok padat (tanpa garis dekorasi)
     */
    private static function bookingBriefUser(Booking $booking): string
    {
        $basecamp = $booking->basecamp?->name ?? '-';
        $date     = $booking->check_in_date ? $booking->check_in_date->format('d M Y') : '-';
        $parts    = $booking->total_participants;
        return "📌 {$booking->booking_code} · {$basecamp}\n"
            . "📅 {$date} · {$parts} orang\n";
    }

    public static function bookingCreated(Booking $booking): void
    {
        $user = $booking->user;
        $userMsg = "Booking {$booking->booking_code} berhasil dibuat. Silakan lakukan pembayaran melalui halaman pembayaran.";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Booking Berhasil',
            'message' => $userMsg,
            'type' => 'success',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        $detail    = self::bookingDetailAdmin($booking);
        $fullMsg   = "🆕 *BOOKING BARU*\n{$detail}⏳ Status  : Menunggu Pembayaran\n📅 Dibuat  : {$booking->created_at->format('d M Y H:i')} WIB";
        $shortMsg  = "🆕 Booking baru: {$booking->booking_code} | {$user->name} | {$booking->basecamp->name} | " . self::fmtRp($booking->total_amount);
        $webMsg    = "Booking baru: {$booking->booking_code} - {$user->name} - {$booking->basecamp->name} - " . self::fmtRp($booking->total_amount);

        $bcMsg = "🆕 *BOOKING BARU*\n"
            . self::bookingDetailUser($booking)
            . "⏳ Status  : Menunggu Pembayaran\n"
            . "📅 Dibuat  : {$booking->created_at->format('d M Y H:i')} WIB\n\n"
            . "Silakan konfirmasi di dashboard admin.";

        self::notifyAdmins($shortMsg, $fullMsg, 'Booking Baru', $webMsg, 'info', 'booking', $booking->id, $booking->basecamp_id, $bcMsg);

        // Kirim WA ke user — TANPA nominal harga
        $deadlineHours = (int) \App\Domain\Settings\Models\Setting::getValue('payment_deadline_hours', 1);
        $deadlineText = $deadlineHours >= 24
            ? round($deadlineHours / 24) . ' hari'
            : $deadlineHours . ' jam';
        $userWaMsg = "🆕 *BOOKING BERHASIL DIBUAT*\n"
            . self::bookingBriefUser($booking)
            . "⏳ Menunggu Pembayaran\n"
            . "Selesaikan pembayaran dalam {$deadlineText}. Terima kasih! 🏔️";
        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }

        if ($user->notif_email) {
            try {
                Mail::to($user->email)->queue(new BookingCreatedMail($booking));
            } catch (\Exception $e) {
                Log::warning('Gagal kirim email booking created: ' . $e->getMessage());
            }
        }
    }

    public static function paymentUploaded(Booking $booking): void
    {
        $detail   = self::bookingDetailAdmin($booking);
        $fullMsg  = "💳 *BUKTI BAYAR MASUK*\n{$detail}⏳ Status  : Menunggu Konfirmasi\n📅 Upload   : " . now()->format('d M Y H:i') . " WIB";
        $shortMsg = "💳 Bukti bayar: {$booking->booking_code} | {$booking->user->name} | " . self::fmtRp($booking->total_amount);
        $webMsg   = "Bukti bayar masuk: {$booking->booking_code} - {$booking->user->name} - " . self::fmtRp($booking->total_amount);

        $bcMsg = "💳 *BUKTI BAYAR MASUK*\n"
            . self::bookingDetailUser($booking)
            . "⏳ Status  : Menunggu Konfirmasi\n"
            . "📅 Upload  : " . now()->format('d M Y H:i') . " WIB\n\n"
            . "Silakan verifikasi di dashboard admin.";

        self::notifyAdmins($shortMsg, $fullMsg, 'Bukti Pembayaran Diunggah', $webMsg, 'warning', 'booking', $booking->id, $booking->basecamp_id, $bcMsg);

        // WA ke user — TANPA nominal
        $user = $booking->user;
        $userWaMsg = "💳 *BUKTI PEMBAYARAN DITERIMA*\n"
            . self::bookingBriefUser($booking)
            . "⏳ Menunggu Konfirmasi Admin\n"
            . "Bukti Anda sedang diverifikasi. Mohon tunggu konfirmasi. 🙏";
        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }
    }

    public static function paymentConfirmed(Booking $booking): void
    {
        $user = $booking->user;
        $needsBasecamp = !$booking->basecamp_id || $booking->is_basecamp_locked === false;
        $message = $needsBasecamp
            ? "Pembayaran {$booking->booking_code} LUNAS! Silakan masuk ke dashboard untuk memilih Basecamp pendakian Anda."
            : "Pembayaran {$booking->booking_code} LUNAS! Selamat, tiket pendakian Anda sudah aktif.";
        $title = $needsBasecamp ? 'Pembayaran Lunas - Pilih Basecamp' : 'Pembayaran Lunas';

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => $title,
            'message' => $message,
            'type' => 'success',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        $detail   = self::bookingDetailAdmin($booking);
        $nextStep = $needsBasecamp
            ? "Pendaki dapat memilih basecamp & mengunduh tiket."
            : "Pendaki dapat mengunduh tiket.";
        $fullMsg  = "✅ *PEMBAYARAN DIKONFIRMASI*\n{$detail}✅ Status  : LUNAS\n📅 Konfirm : " . now()->format('d M Y H:i') . " WIB\n\n{$nextStep}";
        $shortMsg = "✅ Lunas: {$booking->booking_code} | {$user->name} | " . self::fmtRp($booking->total_amount);
        $webMsg   = "Pembayaran dikonfirmasi: {$booking->booking_code} - {$user->name} - " . self::fmtRp($booking->total_amount);
        $bcStatus = $needsBasecamp ? "LUNAS — Siap Dipilih Basecamp" : "LUNAS";
        $bcMsg = "✅ *PEMBAYARAN DIKONFIRMASI*\n"
            . self::bookingDetailUser($booking)
            . "✅ Status  : {$bcStatus}\n"
            . "📅 Konfirm : " . now()->format('d M Y H:i') . " WIB";

        self::notifyAdmins($shortMsg, $fullMsg, 'Pembayaran Dikonfirmasi', $webMsg, 'success', 'booking', $booking->id, $booking->basecamp_id, $bcMsg);

        // WA ke user — TANPA nominal
        $nextWaStep = $needsBasecamp
            ? "👉 *LANGKAH SELANJUTNYA*: Silakan buka Dashboard Anda untuk *Memilih Basecamp* pilihan Anda dan mengunduh E-Tiket. Selamat mendaki! 🏔️"
            : "👉 Terlampir file E-Tiket PDF resmi Anda. Selamat mendaki! 🏔️";
        $userWaMsg = "✅ *PEMBAYARAN LUNAS*\n"
            . self::bookingBriefUser($booking)
            . "🎉 Pembayaran Anda telah LUNAS!\n{$nextWaStep}";
        SendTelegramMessage::dispatch($fullMsg);
        if ($user->notif_whatsapp) {
            if (!$needsBasecamp) {
                try {
                    $pdfUrl = \App\Helpers\BookingHelper::generateTicketPdfUrl($booking);
                    $fileName = 'E-Tiket-' . $booking->booking_code . '.pdf';
                    $msgWithLink = $userWaMsg . "\n\n📄 *Link Download PDF*:\n{$pdfUrl}";
                    SendWhatsAppMessage::dispatch($user->phone, $msgWithLink, $pdfUrl, $fileName, 'document');
                } catch (\Throwable $e) {
                    Log::warning('Gagal generate PDF untuk WA lunas: ' . $e->getMessage());
                    SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
                }
            } else {
                SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
            }
        }

        if ($user->notif_email) {
            try {
                Mail::to($user->email)->queue(new PaymentConfirmedMail($booking));
            } catch (\Exception $e) {
                Log::warning('Gagal kirim email payment confirmed: ' . $e->getMessage());
            }
        }
    }

    public static function invoiceSent(Booking $booking): void
    {
        $user = $booking->user;
        $message = "Invoice {$booking->booking_code} telah dikirim.";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Invoice Terkirim',
            'message' => $message,
            'type' => 'success',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        $userWaMsg = "🧾 *INVOICE TERKIRIM*\n"
            . self::bookingBriefUser($booking)
            . "Invoice telah dikirim. Cek email/Dashboard untuk detail lengkap.";

        $adminNotif = "🧾 *INVOICE DIKIRIM*\n" . self::bookingDetailAdmin($booking);
        SendTelegramMessage::dispatch($adminNotif);
        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }

        if ($user->notif_email) {
            try {
                Mail::to($user->email)->queue(new \App\Mail\InvoiceMail($booking));
            } catch (\Exception $e) {
                Log::warning('Gagal kirim email invoice: ' . $e->getMessage());
            }
        }
    }

    public static function ticketInfoSent(Booking $booking): void
    {
        $user = $booking->user;
        $message = "E-Tiket {$booking->booking_code} siap di-download dari dashboard pendaki.";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'E-Tiket Siap',
            'message' => $message,
            'type' => 'success',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        // WA ke user — TANPA nominal, KIRIM LAMPIRAN DOKUMEN PDF
        $userWaMsg = "🎫 *E-TIKET RESMI PENDAKIAN*\n"
            . self::bookingBriefUser($booking)
            . "Terlampir file E-Tiket PDF resmi Anda. Silakan tunjukkan QR Code pada file ini saat check-in di basecamp. Selamat mendaki! 🏔️";

        $adminNotif = "🎫 *E-TIKET DIKIRIM*\n" . self::bookingDetailAdmin($booking);
        SendTelegramMessage::dispatch($adminNotif);
        if ($user->notif_whatsapp) {
            try {
                $pdfUrl = \App\Helpers\BookingHelper::generateTicketPdfUrl($booking);
                $fileName = 'E-Tiket-' . $booking->booking_code . '.pdf';
                $msgWithLink = $userWaMsg . "\n\n📄 *Link Download PDF*:\n{$pdfUrl}";
                SendWhatsAppMessage::dispatch($user->phone, $msgWithLink, $pdfUrl, $fileName, 'document');
            } catch (\Throwable $e) {
                Log::warning('Gagal generate PDF untuk WA ticket: ' . $e->getMessage());
                SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
            }
        }

        if ($user->notif_email) {
            try {
                Mail::to($user->email)->queue(new \App\Mail\TicketInfoMail($booking));
            } catch (\Exception $e) {
                Log::warning('Gagal kirim email ticket info: ' . $e->getMessage());
            }
        }
    }

    public static function paymentRejected(Booking $booking, string $reason): void
    {
        $user = $booking->user;
        $message = "Pembayaran {$booking->booking_code} ditolak. Alasan: {$reason}";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Pembayaran Ditolak',
            'message' => $message,
            'type' => 'danger',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        $detail   = self::bookingDetailAdmin($booking);
        $fullMsg  = "❌ *PEMBAYARAN DITOLAK*\n{$detail}⚠️ Alasan  : {$reason}\n📅 Ditolak : " . now()->format('d M Y H:i') . " WIB";
        $shortMsg = "❌ Ditolak: {$booking->booking_code} | {$user->name} | {$reason}";
        $webMsg   = "Pembayaran ditolak: {$booking->booking_code} - {$user->name} - Alasan: {$reason}";
        $bcMsg = "❌ *PEMBAYARAN DITOLAK*\n"
            . self::bookingDetailUser($booking)
            . "⚠️ Alasan  : {$reason}\n"
            . "📅 Ditolak : " . now()->format('d M Y H:i') . " WIB";

        self::notifyAdmins($shortMsg, $fullMsg, 'Pembayaran Ditolak', $webMsg, 'danger', 'booking', $booking->id, $booking->basecamp_id, $bcMsg);

        // WA ke user — TANPA nominal
        $userWaMsg = "❌ *PEMBAYARAN DITOLAK*\n"
            . self::bookingBriefUser($booking)
            . "⚠️ Alasan: {$reason}\n"
            . "Hubungi admin atau unggah ulang bukti pembayaran yang valid.";
        SendTelegramMessage::dispatch($fullMsg);
        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }

        if ($user->notif_email) {
            try {
                Mail::to($user->email)->queue(new \App\Mail\PaymentRejectedMail($booking, $reason));
            } catch (\Exception $e) {
                Log::warning('Gagal kirim email payment rejected: ' . $e->getMessage());
            }
        }
    }

    public static function bookingExpired(Booking $booking): void
    {
        $user = $booking->user;
        $deadlineHours = (int) \App\Domain\Settings\Models\Setting::getValue('payment_deadline_hours', 1);
        $deadlineText = $deadlineHours >= 24
            ? round($deadlineHours / 24) . ' hari'
            : $deadlineHours . ' jam';
        $message = "Booking {$booking->booking_code} dibatalkan otomatis karena batas waktu pembayaran {$deadlineText} telah habis.";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Booking Kedaluwarsa',
            'message' => $message,
            'type' => 'warning',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        $detail   = self::bookingDetailAdmin($booking);
        $fullMsg  = "⏰ *BOOKING KEDALUWARSA*\n{$detail}❌ Status  : Dibatalkan Otomatis\n📅 Waktu   : " . now()->format('d M Y H:i') . " WIB\n\nBatas waktu pembayaran {$deadlineText} telah habis.";
        $shortMsg = "⏰ Kedaluwarsa: {$booking->booking_code} | {$user->name} | {$booking->basecamp->name}";
        $webMsg   = "Booking kedaluwarsa: {$booking->booking_code} - {$user->name} - {$booking->basecamp->name}";
        $bcMsg = "⏰ *BOOKING KEDALUWARSA*\n"
            . self::bookingDetailUser($booking)
            . "❌ Status  : Dibatalkan — Waktu Habis\n"
            . "📅 Waktu   : " . now()->format('d M Y H:i') . " WIB";

        self::notifyAdmins($shortMsg, $fullMsg, 'Booking Kedaluwarsa', $webMsg, 'warning', 'booking', $booking->id, $booking->basecamp_id, $bcMsg);

        // WA ke user — TANPA nominal
        $userWaMsg = "⏰ *BOOKING BATAL OTOMATIS*\n"
            . self::bookingBriefUser($booking)
            . "❌ Batas waktu pembayaran {$deadlineText} telah habis.\n"
            . "Silakan buat booking baru jika ingin mendaki.";
        SendTelegramMessage::dispatch($fullMsg);
        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }
    }

    public static function refundProcessed(Booking $booking): void
    {
        $user = $booking->user;
        $amount = self::fmtRp($booking->refund_amount);
        $message = "Refund {$amount} untuk booking {$booking->booking_code} telah diproses.";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Refund Diproses',
            'message' => $message,
            'type' => 'info',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        $detail   = self::bookingDetailAdmin($booking);
        $fullMsg  = "💰 *REFUND DIPROSES*\n{$detail}💵 Refund  : {$amount}\n📅 Diproses: " . now()->format('d M Y H:i') . " WIB";
        $shortMsg = "💰 Refund: {$booking->booking_code} | {$user->name} | {$amount}";
        $webMsg   = "Refund diproses: {$booking->booking_code} - {$user->name} - {$amount}";
        $bcMsg = "💰 *REFUND DIPROSES*\n"
            . self::bookingDetailUser($booking)
            . "✅ Refund  : Sedang diproses\n"
            . "📅 Tanggal : " . now()->format('d M Y H:i') . " WIB";

        self::notifyAdmins($shortMsg, $fullMsg, 'Refund Diproses', $webMsg, 'info', 'booking', $booking->id, $booking->basecamp_id, $bcMsg);

        // Email ke user
        if ($user->notif_email) {
            try {
                Mail::to($user->email)->queue(new RefundProcessedMail($booking));
            } catch (\Exception $e) {
                Log::warning('Gagal kirim email refund processed: ' . $e->getMessage());
            }
        }

        // WA ke user — TANPA nominal spesifik
        $userWaMsg = "💰 *REFUND DIPROSES*\n"
            . self::bookingBriefUser($booking)
            . "Refund sedang diproses. Cek dashboard untuk info lebih lanjut. 🙏";
        SendTelegramMessage::dispatch($fullMsg);
        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }
    }

    public static function rescheduleRequested(Booking $booking): void
    {
        $user = $booking->user;
        $newDate = $booking->reschedule_requested_to?->format('d M Y') ?? '-';
        $oldDate = $booking->check_in_date->format('d M Y');

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Reschedule Diajukan',
            'message' => "Permintaan reschedule booking {$booking->booking_code} ke {$newDate} telah dikirim.",
            'type' => 'info',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        $detail   = self::bookingDetailAdmin($booking);
        $fullMsg  = "📅 *PERMINTAAN RESCHEDULE*\n{$detail}📆 Tgl Awal : {$oldDate}\n📆 Tgl Baru : {$newDate}\n⏳ Status   : Menunggu Konfirmasi Admin";
        $shortMsg = "📅 Reschedule: {$booking->booking_code} | {$user->name} | {$oldDate} → {$newDate}";
        $webMsg   = "Permintaan reschedule: {$booking->booking_code} - {$user->name} - {$booking->basecamp->name} {$oldDate} → {$newDate}";

        $bcMsg = "📅 *PERMINTAAN RESCHEDULE*\n"
            . self::bookingDetailUser($booking)
            . "📆 Tgl Awal : {$oldDate}\n"
            . "📆 Tgl Baru : {$newDate}\n"
            . "⏳ Status   : Menunggu Konfirmasi";

        self::notifyAdmins($shortMsg, $fullMsg, 'Permintaan Reschedule', $webMsg, 'warning', 'booking', $booking->id, $booking->basecamp_id, $bcMsg);
    }

    public static function rescheduleApproved(Booking $booking, ?string $actionByName = null): void
    {
        $user = $booking->user;
        $newDate = $booking->rescheduled_to?->format('d M Y') ?? '-';
        $by = $actionByName ?? 'Admin';
        $message = "Reschedule {$booking->booking_code} disetujui oleh {$by}. Jadwal baru: {$newDate}.";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Reschedule Disetujui',
            'message' => $message,
            'type' => 'success',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        $detail   = self::bookingDetailAdmin($booking);
        $fullMsg  = "✅ *RESCHEDULE DISETUJUI*\n{$detail}📆 Jadwal Baru : {$newDate}\n👤 Disetujui   : {$by}";
        $shortMsg = "✅ Reschedule: {$booking->booking_code} | {$user->name} | Baru: {$newDate}";
        $webMsg   = "Reschedule disetujui: {$booking->booking_code} - {$user->name} - Jadwal baru: {$newDate}";
        $bcMsg = "✅ *RESCHEDULE DISETUJUI*\n"
            . self::bookingDetailUser($booking)
            . "📆 Jadwal Baru : {$newDate}\n"
            . "👤 Disetujui   : {$by}";

        self::notifyAdmins($shortMsg, $fullMsg, 'Reschedule Disetujui', $webMsg, 'success', 'booking', $booking->id, $booking->basecamp_id, $bcMsg);

        // WA ke user — TANPA nominal
        $userWaMsg = "✅ *RESCHEDULE DISETUJUI*\n"
            . self::bookingBriefUser($booking)
            . "📆 Jadwal Baru: {$newDate}\n"
            . "Perubahan jadwal telah disetujui. Selamat mendaki! 🏔️";
        SendTelegramMessage::dispatch($fullMsg);
        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }
    }

    public static function rescheduleRejected(Booking $booking, ?string $actionByName = null): void
    {
        $user = $booking->user;
        $by = $actionByName ?? 'Admin';
        $message = "Reschedule {$booking->booking_code} ditolak oleh {$by}.";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Reschedule Ditolak',
            'message' => $message,
            'type' => 'danger',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        $detail   = self::bookingDetailAdmin($booking);
        $fullMsg  = "❌ *RESCHEDULE DITOLAK*\n{$detail}👤 Ditolak  : {$by}";
        $shortMsg = "❌ Reschedule ditolak: {$booking->booking_code} | {$user->name} | oleh {$by}";
        $webMsg   = "Reschedule ditolak: {$booking->booking_code} - {$user->name} - Ditolak oleh {$by}";
        $bcMsg = "❌ *RESCHEDULE DITOLAK*\n"
            . self::bookingDetailUser($booking)
            . "👤 Ditolak  : {$by}";

        self::notifyAdmins($shortMsg, $fullMsg, 'Reschedule Ditolak', $webMsg, 'danger', 'booking', $booking->id, $booking->basecamp_id, $bcMsg);

        // WA ke user — TANPA nominal
        $userWaMsg = "❌ *RESCHEDULE DITOLAK*\n"
            . self::bookingBriefUser($booking)
            . "Permintaan perubahan jadwal tidak dapat disetujui. Hubungi admin untuk info lebih lanjut.";
        SendTelegramMessage::dispatch($fullMsg);
        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }
    }

    public static function refundRequestSubmitted(Booking $booking, \App\Domain\Booking\Models\RefundRequest $refundRequest): void
    {
        $user = $booking->user;
        $message = "Pengajuan refund booking {$booking->booking_code} telah dikirim dan menunggu proses admin.";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Refund Diajukan',
            'message' => $message,
            'type' => 'info',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        $detail   = self::bookingDetailAdmin($booking);
        $fullMsg  = "💸 *PENGAJUAN REFUND*\n{$detail}📝 Alasan  : {$refundRequest->reason}\n⏳ Status   : Menunggu Proses Admin";
        $shortMsg = "💸 Refund Request: {$booking->booking_code} | {$user->name}";
        $webMsg   = "Pengajuan refund: {$booking->booking_code} - {$user->name} - {$booking->basecamp->name}";
        $bcMsg = "💸 *PENGAJUAN REFUND*\n"
            . self::bookingDetailUser($booking)
            . "📝 Alasan  : {$refundRequest->reason}\n"
            . "⏳ Status   : Menunggu Proses";

        self::notifyAdmins($shortMsg, $fullMsg, 'Pengajuan Refund', $webMsg, 'warning', 'booking', $booking->id, $booking->basecamp_id, $bcMsg);
    }

    public static function refundRequestRejected(Booking $booking, string $note, ?string $actionByName = null): void
    {
        $user = $booking->user;
        $by = $actionByName ?? 'Admin';
        $message = "Pengajuan refund {$booking->booking_code} ditolak oleh {$by}." . ($note ? " Alasan: {$note}" : '');

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Refund Ditolak',
            'message' => $message,
            'type' => 'danger',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        $detail   = self::bookingDetailAdmin($booking);
        $fullMsg  = "❌ *REFUND DITOLAK*\n{$detail}👤 Ditolak : {$by}" . ($note ? "\n📝 Alasan : {$note}" : '');
        $shortMsg = "❌ Refund ditolak: {$booking->booking_code} | {$user->name} | oleh {$by}";
        $webMsg   = "Refund ditolak: {$booking->booking_code} - {$user->name} - Ditolak oleh {$by}";
        $bcMsg = "❌ *REFUND DITOLAK*\n"
            . self::bookingDetailUser($booking)
            . "👤 Ditolak  : {$by}"
            . ($note ? "\n📝 Alasan : {$note}" : '');

        self::notifyAdmins($shortMsg, $fullMsg, 'Refund Ditolak', $webMsg, 'danger', 'booking', $booking->id, $booking->basecamp_id, $bcMsg);

        $userWaMsg = "❌ *PENGAJUAN REFUND DITOLAK*\n"
            . self::bookingBriefUser($booking)
            . ($note ? "📝 Alasan: {$note}\n" : '')
            . "Silakan hubungi CS untuk info lebih lanjut.";
        SendTelegramMessage::dispatch($fullMsg);
        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }
    }

    public static function refundRequestEnabled(Booking $booking): void
    {
        $user = $booking->user;
        $message = "Izin pengajuan refund untuk booking {$booking->booking_code} telah diaktifkan oleh admin. Anda kini dapat mengajukan refund di aplikasi.";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Izin Refund Diaktifkan',
            'message' => $message,
            'type' => 'info',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        // WA ke user
        $userWaMsg = "📝 *IZIN REFUND DIAKTIFKAN*\n"
            . self::bookingBriefUser($booking)
            . "Izin pengajuan refund untuk booking Anda telah diaktifkan oleh admin. Silakan buka aplikasi Gede Booking Anda untuk mengajukan refund. 🙏";

        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }
    }

    public static function checkInCompleted(Booking $booking, string $memberName, ?string $actionByName = null): void
    {
        $user = $booking->user;
        $by = $actionByName ?? 'Admin';
        $message = "Check-in {$memberName} untuk booking {$booking->booking_code} dilakukan oleh {$by}.";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Check-in Berhasil',
            'message' => $message,
            'type' => 'success',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        // WA ke user — TANPA nominal
        $userWaMsg = "✅ *CHECK-IN BERHASIL*\n"
            . self::bookingBriefUser($booking)
            . "👣 Anggota: {$memberName}\n"
            . "Selamat mendaki dengan aman! 🏔️";

        // Admin tetap dapat detail lengkap
        $adminNotif = "✅ *CHECK-IN*\n" . self::bookingDetailAdmin($booking)
            . "👣 Anggota   : {$memberName}\n👤 Oleh      : {$by}";
        SendTelegramMessage::dispatch($adminNotif);
        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }
    }

    public static function bookingRescheduled(Booking $booking): void
    {
        $user = $booking->user;
        $reqDate = $booking->reschedule_requested_to?->format('d M Y') ?? $booking->rescheduled_to?->format('d M Y') ?? '-';
        $isApproved = $booking->reschedule_status === 'approved';
        $finalDate = $isApproved && $booking->rescheduled_to
            ? $booking->rescheduled_to->format('d M Y')
            : $reqDate;
        $message = $isApproved
            ? "Booking {$booking->booking_code} diubah jadwalnya menjadi {$finalDate}."
            : "Permintaan reschedule booking {$booking->booking_code} ke {$finalDate} telah dikirim.";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => $isApproved ? 'Jadwal Diubah' : 'Reschedule Diajukan',
            'message' => $message,
            'type' => 'info',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        if (!$isApproved) return;

        $userWaMsg = "📅 *JADWAL BOOKING DIUBAH*\n"
            . self::bookingBriefUser($booking)
            . "📆 Jadwal Baru: {$finalDate}\n"
            . "Jadwal telah berhasil diubah oleh admin. Selamat mendaki! 🏔️";

        $adminNotif = "📅 *RESCHEDULE*\n" . self::bookingDetailAdmin($booking) . "📆 Jadwal Baru: {$finalDate}";
        SendTelegramMessage::dispatch($adminNotif);
        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }
    }

    private static function notifyAdmins(
        string $shortMsg,
        string $fullMsg,
        string $title,
        string $webMsg,
        string $type,
        string $refType,
        $refId,
        ?int $basecampId = null,
        ?string $basecampMsg = null   // pesan khusus untuk WA admin basecamp (tanpa harga)
    ): void {
        $admins = User::whereHas('role', function ($q) {
            $q->where('name', 'super_admin');
        })->get();

        $basecampAdmins = collect();
        $basecampWaNumber = null;

        if ($basecampId) {
            $basecampAdmins = User::where('basecamp_id', $basecampId)
                ->whereHas('role', fn($q) => $q->where('name', 'admin_basecamp'))
                ->get();
            $admins = $admins->merge($basecampAdmins);

            // Ambil nomor WA basecamp dari tabel basecamps (karena diupdate via mobile app profile)
            $basecamp = \App\Domain\Basecamp\Models\Basecamp::find($basecampId);
            if ($basecamp) {
                if (!empty($basecamp->whatsapp)) {
                    $basecampWaNumber = $basecamp->whatsapp;
                } elseif (!empty($basecamp->phone_owner)) {
                    $basecampWaNumber = $basecamp->phone_owner;
                } elseif (!empty($basecamp->phone)) {
                    $basecampWaNumber = $basecamp->phone;
                }
            }
        }

        // In-app notification untuk semua admin (super admin & admin basecamp)
        foreach ($admins as $admin) {
            if (!$admin->notif_in_app) continue;

            $isBasecampAdmin = $admin->hasRole('admin_basecamp');
            $message = self::sanitizeAdminNotificationMessage($webMsg, $isBasecampAdmin);

            $notification = Notification::create([
                'user_id'        => $admin->id,
                'title'          => $title,
                'message'        => $message,
                'type'           => $type,
                'reference_type' => $refType,
                'reference_id'   => $refId,
            ]);
            self::dispatchBroadcast($notification);
        }

        // WA ke admin basecamp — gunakan pesan khusus tanpa nominal jika tersedia
        if ($basecampWaNumber) {
            $bcWaMsg = $basecampMsg ?? self::sanitizeAdminNotificationMessage($fullMsg, true);
            SendWhatsAppMessage::dispatch($basecampWaNumber, $bcWaMsg);
        }

        // WA & Telegram ke platform super admin
        $hasBasecampAdmins = $basecampAdmins->isNotEmpty();
        SendTelegramMessage::dispatch(self::sanitizeAdminNotificationMessage($fullMsg, $hasBasecampAdmins));
        SendWhatsAppMessage::dispatch(null, self::sanitizeAdminNotificationMessage($shortMsg, $hasBasecampAdmins));
    }

    private static function sanitizeAdminNotificationMessage(string $message, bool $isBasecampAdmin): string
    {
        if (!$isBasecampAdmin) {
            return $message;
        }

        // Hapus section pembayaran dan angka harga jika ada.
        $cleaned = preg_replace('/── Pembayaran[\s\S]*?━+\n?/', '', $message);
        $cleaned = preg_replace('/\*?Rp\s*[\d.,]+\*?/', '', $cleaned ?? $message);
        $cleaned = preg_replace('/\s{2,}/', ' ', $cleaned ?? $message);
        $cleaned = preg_replace('/\n{2,}/', "\n", $cleaned ?? $message);
        $cleaned = trim($cleaned ?? $message);
        $cleaned = preg_replace('/\s*-\s*$/', '', $cleaned);

        if ($cleaned === '') {
            return 'Ada notifikasi baru. Silakan cek dashboard untuk detail.';
        }

        return $cleaned;
    }

    public static function sendOTP(User $user, string $otp, string $context = 'verification'): void
    {
        $label = match($context) {
            'forgot' => 'Atur Ulang Kata Sandi',
            'cashback_withdraw' => 'Pencairan Cashback',
            default => 'Verifikasi WhatsApp',
        };
        $validTime = $context === 'cashback_withdraw' ? '10' : '60';
        $message = "*Gede Booking*\n"
            . "Kode OTP {$label}: *{$otp}*\n"
            . "Berlaku {$validTime} menit. Jaga kerahasiaan kode ini.";

        SendWhatsAppMessage::dispatch($user->phone, $message);
    }

    private static function dispatchBroadcast(Notification $notification): void
    {
        try {
            $user = $notification->user;
            if (!$user) {
                return;
            }
            $unreadCount = $user->notifications()->unread()->count();
            event(new NotificationBroadcast($notification, $unreadCount));
        } catch (\Exception $e) {
            Log::warning('Gagal broadcast notifikasi: ' . $e->getMessage());
        }
    }

    public static function bookingReassigned(Booking $booking, string $newBasecampName): void
    {
        $user = $booking->user;
        $message = "Basecamp booking {$booking->booking_code} berhasil dipilih: {$newBasecampName}.";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Basecamp Berhasil Dipilih',
            'message' => $message,
            'type' => 'success',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        self::dispatchBroadcast($notification);

        $detail  = self::bookingDetailUser($booking);
        $fullMsg = "🏕️ *BASECAMP DIPILIH PENDAKI*\n{$detail}📍 Basecamp : {$newBasecampName}\n📅 Dibuat   : " . now()->format('d M Y H:i') . " WIB";
        $shortMsg = "🏕️ Basecamp Dipilih: {$booking->booking_code} → {$newBasecampName}";
        $webMsg   = "Pendaki memilih Basecamp: {$booking->booking_code} - {$user->name} → {$newBasecampName}";
        
        // Pesan khusus WA ke Admin Basecamp mitra yang dipilih
        $bcMsg    = "🏕️ *PENDAKI BARU MEMILIH BASECAMP ANDA*\n"
            . self::bookingDetailUser($booking)
            . "📍 Basecamp : {$newBasecampName}\n"
            . "📅 Terdaftar: " . now()->format('d M Y H:i') . " WIB\n\n"
            . "Pendaki ini telah LUNAS dan resmi memilih basecamp Anda. Data telah masuk ke manifest pendaki di dashboard Anda. Silakan siapkan pelayanan saat pendaki check-in!";

        self::notifyAdmins($shortMsg, $fullMsg, 'Pendaki Memilih Basecamp', $webMsg, 'success', 'booking', $booking->id, $booking->basecamp_id, $bcMsg);

        $userWaMsg = "🏕️ *BASECAMP BERHASIL DIPILIH*\n"
            . self::bookingBriefUser($booking)
            . "📍 Basecamp: {$newBasecampName}\n"
            . "Tunjukkan QR E-Tiket saat check-in di basecamp. Selamat mendaki! 🏔️";
        SendTelegramMessage::dispatch($fullMsg);
        if ($user->notif_whatsapp) {
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }
    }

    /**
     * Sanitize a message specifically for WhatsApp delivery: strip HTML, remove emojis/icons,
     * collapse excessive whitespace and limit repeated newlines.
     */
    public static function referralBonusEarned(User $referrer, User $hiker, int $amount): void
    {
        $rp = self::fmtRp($amount);
        $message = "Hore! Teman yang Anda undang ({$hiker->name}) telah memesan tiket. Anda mendapat bonus {$rp}!";
        
        $notification = Notification::create([
            'user_id' => $referrer->id,
            'title' => 'Bonus Referral',
            'message' => $message,
            'type' => 'success',
            'reference_type' => 'referral',
            'reference_id' => null,
        ]);
        self::dispatchBroadcast($notification);

        if ($referrer->notif_whatsapp) {
            $userWaMsg = "🤝 *BONUS REFERRAL*\n\nTeman Anda (*{$hiker->name}*) telah memesan tiket.\nBonus saldo cashback: *{$rp}*.\n\nTerus bagikan kode referral Anda & kumpulkan bonus tanpa batas! 🏔️";
            SendWhatsAppMessage::dispatch($referrer->phone, $userWaMsg);
        }
    }

    public static function cashbackEarned(User $user, int $amount, string $bookingCode): void
    {
        $rp = self::fmtRp($amount);
        $message = "Selamat! Anda mendapat cashback {$rp} dari pemesanan {$bookingCode}. Saldo cashback Anda bertambah!";

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Cashback Diterima',
            'message' => $message,
            'type' => 'success',
            'reference_type' => 'booking',
            'reference_id' => null,
        ]);
        self::dispatchBroadcast($notification);

        if ($user->notif_whatsapp) {
            $userWaMsg = "🎁 *CASHBACK DITERIMA*\n\nPemesanan {$bookingCode} telah lunas.\nSaldo cashback Anda bertambah *{$rp}*. 🏔️";
            SendWhatsAppMessage::dispatch($user->phone, $userWaMsg);
        }
    }

    public static function sanitizeForWhatsApp(string $message): string
    {
        $cleanMsg = strip_tags($message);
        // Remove common emoji / pictograph ranges
        $cleanMsg = preg_replace('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}\x{1F900}-\x{1F9FF}\x{1FA70}-\x{1FAFF}\x{FE0F}]/u', '', $cleanMsg);
        // Remove other miscellaneous icons that may be used as decorative markers
        $cleanMsg = preg_replace('/[▶︎◀︎••▪︎▪︎─━＊★☆✔✖✳✴️✅❌📌📅📄📧📞📣🔔🎫💳💰🏕️🎒🏔️📝🧾]/u', '', $cleanMsg);
        // Normalize whitespace and newlines
        $cleanMsg = preg_replace('/\s{2,}/', ' ', $cleanMsg);
        $cleanMsg = preg_replace('/\n{3,}/', "\n\n", $cleanMsg);
        $cleanMsg = trim($cleanMsg);

        return $cleanMsg;
    }
}
