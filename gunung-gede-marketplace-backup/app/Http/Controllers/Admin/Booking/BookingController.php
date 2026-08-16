<?php

namespace App\Http\Controllers\Admin\Booking;

use App\Http\Controllers\Controller;
use App\Domain\Booking\Models\Booking;
use App\Domain\Quota\Models\Quota;
use App\Domain\Settings\Models\Setting;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Auth\Models\User;
use App\Helpers\BookingHelper;
use App\Helpers\NotificationHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function allBookings()
    {
        BookingHelper::checkAndExpireOverdueBookings();

        $query = Booking::with(['user', 'basecamp', 'package']);

        if ($bcId = request('basecamp_id')) {
            $query->where('basecamp_id', $bcId);
        }

        if ($status = request('status')) {
            // Fix: Jika filter 'confirmed' atau 'lunas', include keduanya (sama-sama sudah bayar)
            if ($status === 'confirmed' || $status === 'lunas') {
                $query->whereIn('status', ['confirmed', 'lunas']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($date = request('date')) {
            $query->whereDate('created_at', $date);
        }

        if ($source = request('source')) {
            $query->where('source', $source);
        }

        if ($bookingId = request('booking_id')) {
            $query->where('id', $bookingId);
        }

        $bookings = $query->orderBy('created_at', 'desc')->get();

        if (request('tickets') && request('booking_id')) {
            $tickets = Ticket::with('member')->where('booking_id', request('booking_id'))->get()->map(function ($t) {
                return [
                    'id' => $t->id,
                    'status' => $t->status,
                    'checked_in_at' => $t->checked_in_at ? $t->checked_in_at->format('d/m/Y H:i') : null,
                    'member' => [
                        'name' => $t->member->name ?? 'Unknown',
                        'nik' => $t->member->nik ?? '-',
                    ],
                ];
            });
            return response()->json(['tickets' => $tickets]);
        }

        $basecampList = Basecamp::orderBy('name')->get();

        if (request()->ajax()) {
            return view('dashboard.admin.bookings._table', compact('bookings'));
        }

        return view('dashboard.admin.bookings.index', compact('bookings', 'basecampList'));
    }

    public function pendingBookings()
    {
        BookingHelper::checkAndExpireOverdueBookings();

        $bookings = Booking::where('status', 'menunggu_konfirmasi')
            ->with(['user', 'basecamp', 'package', 'payments' => function($q) {
                $q->where('status', 'pending');
            }])
            ->orderBy('created_at', 'asc')
            ->get();

        return view('dashboard.admin.bookings.pending', compact('bookings'));
    }

    public function bookingDetail($uuid)
    {
        $booking = Booking::where('uuid', $uuid)
            ->with(['user', 'basecamp', 'package', 'members.ticket', 'tickets', 'payments', 'rentals.rentalItem'])
            ->firstOrFail();

        $deadlineHours = (int) Setting::getValue('payment_deadline_hours', 1);
        if ($booking->status === 'pending' && $booking->created_at->addHours($deadlineHours)->isPast()) {
            BookingHelper::expireBooking($booking);
            return redirect()->route('admin.bookings.all')->with('error', "Booking telah dibatalkan otomatis karena melewati batas waktu pembayaran {$deadlineHours} jam.");
        }

        return view('dashboard.admin.bookings.show', compact('booking'));
    }

    public function sendInvoice($uuid)
    {
        $booking = Booking::with(['user', 'basecamp'])->where('uuid', $uuid)->firstOrFail();

        NotificationHelper::invoiceSent($booking);

        return back()->with('success', 'Invoice untuk pemesanan ' . $booking->booking_code . ' berhasil dikirim via API Notifikasi WhatsApp/Telegram CS ke pendaki (' . ($booking->user?->phone ?: '-') . ')!');
    }

    public function sendTicketInfo($uuid)
    {
        $booking = Booking::with(['user', 'basecamp'])->where('uuid', $uuid)->firstOrFail();

        NotificationHelper::ticketInfoSent($booking);

        return back()->with('success', 'Informasi E-Tiket untuk pemesanan ' . $booking->booking_code . ' berhasil dikirim via API Notifikasi WhatsApp/Telegram CS ke pendaki (' . ($booking->user->phone ?: '-') . ')!');
    }

    public function checkInTicket($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $ticket = Ticket::with(['booking', 'member'])->lockForUpdate()->findOrFail($id);

                if ($ticket->status !== 'active') {
                    throw new \RuntimeException('Tiket tidak valid untuk check-in (status: ' . $ticket->status . ').');
                }

                if (!in_array($ticket->booking->status, ['confirmed', 'lunas', 'completed'])) {
                    throw new \RuntimeException('Booking tidak dalam status yang valid untuk check-in.');
                }

                $ticket->update([
                    'status' => 'checked_in',
                    'checked_in_at' => now(),
                    'checked_in_by' => Auth::id(),
                ]);

                $totalTickets = Ticket::where('booking_id', $ticket->booking_id)->count();
                $checkedInTickets = Ticket::where('booking_id', $ticket->booking_id)->where('status', 'checked_in')->count();

                if ($totalTickets === $checkedInTickets) {
                    $ticket->booking->update(['status' => 'completed']);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $ticket = Ticket::with(['booking', 'member'])->findOrFail($id);
        NotificationHelper::checkInCompleted($ticket->booking, $ticket->member->name, auth()->user()->basecamp?->name ?? auth()->user()->name);

        return back()->with('success', "Check-in berhasil untuk pendaki: {$ticket->member->name}");
    }

    public function showRescheduleForm($uuid)
    {
        $booking = Booking::where('uuid', $uuid)
            ->with(['basecamp', 'package', 'members'])
            ->firstOrFail();

        if (!in_array($booking->status, ['confirmed', 'lunas', 'completed'])) {
            return redirect()->route('admin.bookings.all')->with('error', 'Tidak dapat mengubah jadwal untuk booking dengan status ini.');
        }

        $quotas = Quota::where('basecamp_id', $booking->basecamp_id)
            ->where('date', '>=', now()->startOfDay())
            ->where('is_active', true)
            ->orderBy('date')
            ->get()
            ->map(function ($q) {
                $q->available = $q->quota_limit - $q->quota_used;
                return $q;
            });

        return view('dashboard.admin.bookings.reschedule', compact('booking', 'quotas'));
    }

    public function processReschedule($uuid, Request $request)
    {
        $booking = Booking::where('uuid', $uuid)
            ->with(['basecamp', 'members'])
            ->firstOrFail();

        if (!in_array($booking->status, ['confirmed', 'lunas', 'completed'])) {
            return redirect()->route('admin.bookings.all')->with('error', 'Tidak dapat mengubah jadwal untuk booking dengan status ini.');
        }

        $request->validate([
            'new_date' => 'required|date|after_or_equal:today',
        ]);

        $newDate = $request->date('new_date');
        $participantCount = $booking->members->count();

        try {
            DB::transaction(function () use ($booking, $newDate, $participantCount) {
                $quota = Quota::where('basecamp_id', $booking->basecamp_id)
                    ->where('date', $newDate)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (!$quota) {
                    throw new \RuntimeException('Tanggal yang dipilih tidak tersedia.');
                }

                $available = $quota->quota_limit - $quota->quota_used;
                if ($participantCount > $available) {
                    throw new \RuntimeException("Kuota tidak mencukupi. Sisa kuota: {$available}, dibutuhkan: {$participantCount}.");
                }

                // Release old quota
                $oldQuota = Quota::where('basecamp_id', $booking->basecamp_id)
                    ->where('date', $booking->check_in_date)
                    ->lockForUpdate()
                    ->first();
                if ($oldQuota) {
                    $oldQuota->decrement('quota_used', $participantCount);
                }

                // Claim new quota
                $quota->increment('quota_used', $participantCount);

                $booking->update([
                    'check_in_date'           => $newDate,
                    'rescheduled_to'          => $newDate,
                    'reschedule_requested_to' => null,
                    'reschedule_status'       => 'approved',
                    'rescheduled_at'          => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['new_date' => $e->getMessage()])->withInput();
        } catch (\Exception $e) {
            Log::error('processReschedule failed: ' . $e->getMessage(), ['uuid' => $uuid]);
            return back()->with('error', 'Terjadi kesalahan sistem. Silakan coba lagi.');
        }

        NotificationHelper::bookingRescheduled($booking);

        return redirect()->route('admin.bookings.all')->with('success', "Jadwal booking {$booking->booking_code} berhasil diubah ke {$newDate->format('d M Y')}.");
    }

    public function rescheduleRequests()
    {
        $requests = Booking::where('reschedule_status', 'pending')
            ->with(['basecamp', 'user', 'package', 'members'])
            ->orderBy('rescheduled_at', 'desc')
            ->paginate(20);

        return view('dashboard.admin.bookings.reschedule-requests', compact('requests'));
    }

    public function approveReschedule($uuid)
    {
        $booking = Booking::where('uuid', $uuid)
            ->with(['members'])
            ->firstOrFail();

        if ($booking->reschedule_status !== 'pending') {
            return back()->with('error', 'Permintaan reschedule ini sudah diproses.');
        }

        $newDate = $booking->reschedule_requested_to;
        $participantCount = $booking->members->count();
        $oldDate = $booking->check_in_date;

        try {
            DB::transaction(function () use ($booking, $newDate, $participantCount) {
                $quota = Quota::where('basecamp_id', $booking->basecamp_id)
                    ->where('date', $newDate)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (!$quota) {
                    throw new \RuntimeException('Kuota untuk tanggal yang diminta tidak tersedia.');
                }

                $available = $quota->quota_limit - $quota->quota_used;
                if ($participantCount > $available) {
                    throw new \RuntimeException("Kuota tidak mencukupi. Sisa kuota: {$available}, dibutuhkan: {$participantCount}.");
                }

                // Release old quota
                $oldQuota = Quota::where('basecamp_id', $booking->basecamp_id)
                    ->where('date', $booking->check_in_date)
                    ->lockForUpdate()
                    ->first();
                if ($oldQuota) {
                    $oldQuota->decrement('quota_used', $participantCount);
                }

                // Claim new quota
                $quota->increment('quota_used', $participantCount);

                $booking->update([
                    'check_in_date'           => $newDate,
                    'rescheduled_to'          => $newDate,
                    'reschedule_requested_to' => null,
                    'reschedule_status'       => 'approved',
                    'rescheduled_at'          => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            Log::error('approveReschedule failed: ' . $e->getMessage(), ['uuid' => $uuid]);
            return back()->with('error', 'Terjadi kesalahan sistem. Silakan coba lagi.');
        }

        NotificationHelper::rescheduleApproved($booking, auth()->user()->basecamp?->name ?? auth()->user()->name);

        return redirect()->route('admin.booking.reschedule-requests')->with('success', "Reschedule booking {$booking->booking_code} dari {$oldDate->format('d M Y')} ke {$newDate->format('d M Y')} telah disetujui.");
    }

    public function rejectReschedule($uuid)
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();

        if ($booking->reschedule_status !== 'pending') {
            return back()->with('error', 'Permintaan reschedule ini sudah diproses.');
        }

        $booking->update([
            'reschedule_requested_to' => null,
            'reschedule_status' => 'rejected',
        ]);

        NotificationHelper::rescheduleRejected($booking, auth()->user()->basecamp?->name ?? auth()->user()->name);

        return redirect()->route('admin.booking.reschedule-requests')->with('success', "Permintaan reschedule booking {$booking->booking_code} ditolak.");
    }

    public function reassignBasecamp($uuid, Request $request)
    {
        $booking = Booking::where('uuid', $uuid)->firstOrFail();

        if ($booking->is_basecamp_locked || in_array($booking->status, ['lunas', 'checked_in', 'completed', 'ditolak', 'batal'])) {
            return back()->with('error', 'Basecamp tidak bisa diubah. Status pemesanan sudah ' . strtoupper($booking->status) . '.');
        }

        $request->validate([
            'basecamp_id' => ['required', 'exists:basecamps,id'],
        ]);

        $newBasecampId = (int) $request->basecamp_id;

        $newBasecamp = Basecamp::find($newBasecampId);
        if (!$newBasecamp) {
            return back()->with('error', 'Basecamp tidak ditemukan.');
        }

        $memberCount = $booking->members()->count();

        try {
            DB::transaction(function () use ($booking, $newBasecampId, $memberCount) {
                $quota = Quota::where('basecamp_id', $newBasecampId)
                    ->where('date', $booking->check_in_date)
                    ->lockForUpdate()
                    ->first();

                if (!$quota || !$quota->is_active || $quota->available_quota < $memberCount) {
                    throw new \RuntimeException('Kuota tidak mencukupi di basecamp yang dipilih.');
                }

                $oldQuota = Quota::where('basecamp_id', $booking->basecamp_id)
                    ->where('date', $booking->check_in_date)
                    ->lockForUpdate()
                    ->first();
                if ($oldQuota) {
                    $oldQuota->decrement('quota_used', $memberCount);
                }

                $quota->increment('quota_used', $memberCount);

                $booking->update(['basecamp_id' => $newBasecampId]);

                \App\Helpers\NotificationHelper::bookingReassigned($booking, $newBasecamp->name);
            });

            return back()->with('success', "Basecamp booking {$booking->booking_code} berhasil diubah ke {$newBasecamp->name}.");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            Log::error('reassignBasecamp failed: ' . $e->getMessage(), ['uuid' => $uuid]);
            return back()->with('error', 'Terjadi kesalahan sistem. Silakan coba lagi.');
        }
    }
}
