<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Domain\Booking\Models\Booking;
use App\Domain\Finance\Models\BasecampRevenue;
use App\Domain\Finance\Models\Expense;
use App\Domain\Basecamp\Models\Basecamp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class ReportController extends Controller
{
    public function exportBookings(Request $request)
    {
        $query = Booking::with(['user', 'basecamp', 'package']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('basecamp_id')) {
            $query->where('basecamp_id', $request->basecamp_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        $bookings = $query->orderBy('created_at', 'desc')->get();

        $headers = [
            'ID', 'Booking Code', 'Source', 'User', 'Basecamp', 'Package',
            'Check In', 'Total Amount', 'Status', 'Created At',
        ];

        $callback = function () use ($headers, $bookings) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $headers);

            foreach ($bookings as $b) {
                fputcsv($file, [
                    $b->id,
                    $b->booking_code,
                    $b->source === 'mobile' ? 'App' : 'Web',
                    $b->user?->name ?? '-',
                    $b->basecamp?->name ?? '-',
                    $b->package?->name ?? '-',
                    $b->check_in_date?->format('Y-m-d') ?? '-',
                    $b->total_amount,
                    $b->status,
                    $b->created_at->format('Y-m-d H:i'),
                ]);
            }

            fclose($file);
        };

        $filename = 'bookings-export-' . now()->format('YmdHis') . '.csv';

        return Response::stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function exportRevenue(Request $request)
    {
        $query = BasecampRevenue::with(['basecamp', 'booking' => fn($q) => $q
            ->withCount('members')
            ->withSum('rentals', 'subtotal')
        ]);

        if ($request->filled('basecamp_id')) {
            $query->where('basecamp_id', $request->basecamp_id);
        }

        if ($request->filled('year')) {
            $query->whereYear('recorded_at', $request->year);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('recorded_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('recorded_at', '<=', $request->date_to);
        }

        $revenues = $query->orderBy('recorded_at', 'desc')->get();

        $headers = ['ID', 'Basecamp', 'Booking Code', 'Amount', 'Paket', 'Sewa Alat', 'Recorded At'];

        $callback = function () use ($headers, $revenues) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $headers);

            foreach ($revenues as $r) {
                $breakdown = $r->booking
                    ? \App\Helpers\BookingHelper::basecampRevenueBreakdown($r->booking)
                    : ['package_amount' => 0.0, 'rental_amount' => 0.0];
                fputcsv($file, [
                    $r->id,
                    $r->basecamp?->name ?? '-',
                    $r->booking?->booking_code ?? '-',
                    $r->amount,
                    number_format((float) $breakdown['package_amount'], 0, ',', '.'),
                    number_format((float) $breakdown['rental_amount'], 0, ',', '.'),
                    $r->recorded_at?->format('Y-m-d H:i') ?? '-',
                ]);
            }

            fclose($file);
        };

        $filename = 'revenue-export-' . now()->format('YmdHis') . '.csv';

        return Response::stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function exportExpenses(Request $request)
    {
        $query = Expense::query();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('expense_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('expense_date', '<=', $request->date_to);
        }

        $expenses = $query->orderBy('expense_date', 'desc')->get();

        $headers = ['ID', 'Description', 'Amount', 'Category', 'Date', 'Notes'];

        $callback = function () use ($headers, $expenses) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $headers);

            foreach ($expenses as $e) {
                fputcsv($file, [
                    $e->id,
                    $e->description,
                    $e->amount,
                    $e->category,
                    $e->expense_date?->format('Y-m-d') ?? '-',
                    $e->notes ?? '-',
                ]);
            }

            fclose($file);
        };

        $filename = 'expenses-export-' . now()->format('YmdHis') . '.csv';

        return Response::stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function exportProfit(Request $request)
    {
        $query = Booking::with(['user', 'basecamp', 'package', 'members'])
            ->whereIn('status', ['confirmed', 'lunas', 'completed']);

        if ($request->filled('basecamp_id')) {
            $query->where('basecamp_id', $request->basecamp_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $bookings = $query->orderBy('created_at', 'desc')->get();

        $headers = [
            'ID', 'Invoice / Booking Code', 'Tanggal Booking', 'Pendaki / User', 
            'Basecamp', 'Paket Pendakian', 'Jumlah Pendaki', 
            'Total Bayar (Penjualan)', 'Modal Basecamp', 'Laba Bersih', 'Status'
        ];

        $callback = function () use ($headers, $bookings) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $headers);

            foreach ($bookings as $b) {
                $groupSize = $b->members->count() ?: ($b->group_size ?: 1);
                $modal = (float)$b->unit_cost * $groupSize + (float)$b->rentals()->sum('subtotal');
                $sales = (float)$b->total_amount;
                $profit = $sales - $modal;

                fputcsv($file, [
                    $b->id,
                    $b->booking_code,
                    $b->created_at->format('Y-m-d H:i'),
                    $b->user?->name ?? '-',
                    $b->basecamp?->name ?? '-',
                    $b->package?->name ?? '-',
                    $groupSize,
                    $sales,
                    $modal,
                    $profit,
                    $b->status_label,
                ]);
            }

            fclose($file);
        };

        $filename = 'profit-invoice-export-' . now()->format('YmdHis') . '.csv';

        return Response::stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
