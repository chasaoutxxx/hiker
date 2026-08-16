<?php

namespace App\Http\Controllers\Basecamp;

use App\Http\Controllers\Controller;
use App\Domain\Booking\Models\Booking;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Quota\Models\Quota;
use App\Domain\Package\Models\Package;
use App\Domain\Basecamp\Models\Facility;
use App\Domain\Finance\Models\BasecampRevenue;
use App\Helpers\ImageHelper;
use App\Helpers\BookingHelper;
use App\Helpers\NotificationHelper;
use App\Domain\Basecamp\Models\RentalItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BasecampDashboardController extends Controller
{
    private function getBasecamp()
    {
        $user = Auth::user();

        // Admin basecamp — pakai basecamp_id dari akunnya sendiri
        if ($user->hasRole('admin_basecamp') && $user->basecamp_id) {
            return \App\Domain\Basecamp\Models\Basecamp::with('photos')->findOrFail($user->basecamp_id);
        }

        // Super admin — pakai session active_basecamp_id
        $basecampId = session('active_basecamp_id');
        $basecamp = null;
        if ($basecampId) {
            $basecamp = \App\Domain\Basecamp\Models\Basecamp::with('photos')->find($basecampId);
        }
        if (!$basecamp) {
            $firstBc = \App\Domain\Basecamp\Models\Basecamp::with('photos')->first();
            $basecampId = $firstBc?->id;
            session(['active_basecamp_id' => $basecampId]);
            $basecamp = $firstBc;
        }

        if (!$basecamp) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                redirect()->route('admin.basecamps')->with('error', 'Belum ada basecamp terdaftar. Silakan buat basecamp terlebih dahulu.')
            );
        }

        return $basecamp;
    }

    public function index()
    {
        BookingHelper::checkAndExpireOverdueBookings();

        $basecamp = $this->getBasecamp();

        $totalBookings = Booking::where('basecamp_id', $basecamp->id)->count();
        $totalRevenue = BasecampRevenue::where('basecamp_id', $basecamp->id)
            ->selectRaw('COALESCE(SUM(amount), 0) as total')
            ->value('total');
        $pendingBookings = Booking::where('basecamp_id', $basecamp->id)->where('status', 'pending')->count();
        $pendingConfirmations = Booking::where('basecamp_id', $basecamp->id)->where('status', 'menunggu_konfirmasi')->count();
        $pendingReschedules = Booking::where('basecamp_id', $basecamp->id)->where('reschedule_status', 'pending')->count();
        $activeBookings = Booking::where('basecamp_id', $basecamp->id)->whereIn('status', ['confirmed', 'lunas', 'completed'])->count();
        
        $todayArrivals = Booking::where('basecamp_id', $basecamp->id)
            ->whereDate('check_in_date', now()->toDateString())
            ->whereIn('status', ['confirmed', 'lunas'])
            ->with('members', 'user', 'package', 'tickets')
            ->withCount('members')
            ->get();

        $today = now()->toDateString();
        $todayCheckIns = Ticket::whereHas('booking', fn($q) => $q->where('basecamp_id', $basecamp->id))
            ->whereDate('checked_in_at', $today)
            ->where('status', 'checked_in')
            ->count();
        $totalTodayTickets = Ticket::whereHas('booking', fn($q) => $q->where('basecamp_id', $basecamp->id))
            ->whereDate('created_at', $today)
            ->count();

        $totalOrders = Booking::where('basecamp_id', $basecamp->id)
            ->whereIn('status', ['confirmed', 'lunas', 'completed'])
            ->count();

        $activePackages = Package::where('basecamp_id', $basecamp->id)->where('is_active', true)->count();

        $todayQuota = Quota::where('basecamp_id', $basecamp->id)
            ->whereBetween('date', [
                \Carbon\Carbon::parse($today)->startOfDay(),
                \Carbon\Carbon::parse($today)->endOfDay(),
            ])->first();
        $quotaUsed = $todayQuota ? (int)$todayQuota->quota_used : 0;
        $quotaLimit = $todayQuota ? (int)$todayQuota->quota_limit : 0;

        $recentBookings = Booking::where('basecamp_id', $basecamp->id)
            ->with(['user', 'package'])
            ->withCount('members')
            ->latest()
            ->limit(5)
            ->get();

        // Revenue reports by basecamp_revenues table
        $currentYear = now()->year;
        $isSqlite = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite';
        $monthSql = $isSqlite ? "CAST(strftime('%m', recorded_at) AS INTEGER)" : "MONTH(recorded_at)";
        $yearSql = $isSqlite ? "CAST(strftime('%Y', recorded_at) AS INTEGER)" : "YEAR(recorded_at)";

        $monthlyRevenue = BasecampRevenue::where('basecamp_id', $basecamp->id)
            ->whereYear('recorded_at', $currentYear)
            ->selectRaw("{$monthSql} as month")
            ->selectRaw('COALESCE(SUM(amount), 0) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        $yearlyRevenue = BasecampRevenue::where('basecamp_id', $basecamp->id)
            ->selectRaw("{$yearSql} as year")
            ->selectRaw('COALESCE(SUM(amount), 0) as total')
            ->groupBy('year')
            ->orderBy('year', 'desc')
            ->pluck('total', 'year');

        // Breakdown total pendapatan: paket vs sewa alat (hak basecamp)
        $revenueRecords = BasecampRevenue::where('basecamp_id', $basecamp->id)
            ->with(['booking' => fn($q) => $q
                ->withCount('members')
                ->withSum('rentals', 'subtotal')
            ])
            ->get();
        $totalPackageRevenue = 0.0;
        $totalRentalRevenue = 0.0;
        foreach ($revenueRecords as $r) {
            if (!$r->booking) {
                continue;
            }
            $bd = \App\Helpers\BookingHelper::basecampRevenueBreakdown($r->booking);
            $totalPackageRevenue += $bd['package_amount'];
            $totalRentalRevenue += $bd['rental_amount'];
        }

        $lowStockItems = RentalItem::where('basecamp_id', $basecamp->id)
            ->where('is_active', true)
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->get();

        return view('dashboard.basecamp.index', compact(
            'basecamp', 'totalBookings', 'totalRevenue', 'pendingBookings',
            'pendingConfirmations', 'pendingReschedules', 'todayArrivals',
            'totalOrders', 'activeBookings',
            'monthlyRevenue', 'yearlyRevenue', 'currentYear',
            'totalPackageRevenue', 'totalRentalRevenue',
            'activePackages', 'todayQuota', 'quotaUsed', 'quotaLimit',
            'todayCheckIns', 'totalTodayTickets', 'recentBookings',
            'lowStockItems'
        ));
    }

    public function bookings(Request $request)
    {
        BookingHelper::checkAndExpireOverdueBookings();

        $basecamp = $this->getBasecamp();

        $query = Booking::with(['user', 'package', 'basecamp'])
            ->where('basecamp_id', $basecamp->id);

        if ($request->filled('status')) {
            // Fix: Jika filter 'confirmed', include 'lunas' juga (karena sama-sama sudah bayar)
            if ($request->status === 'confirmed') {
                $query->whereIn('status', ['confirmed', 'lunas']);
            } elseif ($request->status === 'lunas') {
                $query->whereIn('status', ['confirmed', 'lunas']);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('search')) {
            $query->where('booking_code', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('date_from')) {
            $query->whereDate('check_in_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('check_in_date', '<=', $request->date_to);
        }

        $bookings = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        if ($request->ajax()) {
            return view('dashboard.basecamp._bookings_table', compact('bookings'));
        }

        return view('dashboard.basecamp.bookings', compact('bookings'));
    }

    public function bookingDetails($id)
    {
        $basecamp = $this->getBasecamp();

        $booking = Booking::where('id', $id)
            ->where('basecamp_id', $basecamp->id)
            ->with(['user', 'basecamp', 'package', 'members.ticket', 'tickets', 'payments', 'rentals.rentalItem'])
            ->firstOrFail();

        // Auto-expire
        $deadlineHours = (int) \App\Domain\Settings\Models\Setting::getValue('payment_deadline_hours', 1);
        if ($booking->status === 'pending' && $booking->created_at->addHours($deadlineHours)->isPast()) {
            \App\Helpers\BookingHelper::expireBooking($booking);
            return redirect()->route('basecamp.bookings.show', $booking->id)->with('error', "Booking telah dibatalkan otomatis karena melewati batas waktu pembayaran {$deadlineHours} jam.");
        }

        return view('dashboard.basecamp.booking-details', compact('booking'));
    }

    public function checkInTicket(Request $request)
    {
        $request->validate([
            'ticket_code' => 'required|string',
        ]);

        $basecamp = $this->getBasecamp();

        try {
            DB::transaction(function () use ($request, $basecamp) {
                $ticket = Ticket::where('ticket_code', $request->ticket_code)
                    ->with('booking.basecamp', 'member')
                    ->lockForUpdate()
                    ->first();

                if (!$ticket) {
                    throw new \RuntimeException('Kode tiket tidak valid.');
                }

                if ((int) $ticket->booking->basecamp_id !== (int) $basecamp->id) {
                    if (!Auth::user()->hasRole('super_admin')) {
                        throw new \RuntimeException('Tiket ini milik basecamp lain.');
                    }
                }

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

                $totalTicketsForBooking = Ticket::where('booking_id', $ticket->booking_id)->count();
                $isGroupTicket = $totalTicketsForBooking === 1;

                if ($isGroupTicket) {
                    $ticket->booking->update(['status' => 'completed']);
                    NotificationHelper::checkInCompleted($ticket->booking, $ticket->member->name, $basecamp->name);
                    return;
                }

                $totalTickets = Ticket::where('booking_id', $ticket->booking_id)->count();
                $checkedInTickets = Ticket::where('booking_id', $ticket->booking_id)->where('status', 'checked_in')->count();

                if ($totalTickets === $checkedInTickets) {
                    $ticket->booking->update(['status' => 'completed']);
                }

                NotificationHelper::checkInCompleted($ticket->booking, $ticket->member->name, $basecamp->name);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Check-in berhasil untuk pendaki.");
    }

    // Packages CRUD
    public function packages()
    {
        $basecamp = $this->getBasecamp();
        $packages = Package::where('basecamp_id', $basecamp->id)->with('facilities')->get();
        return view('dashboard.basecamp.packages.index', compact('packages', 'basecamp'));
    }

    public function createPackage()
    {
        $basecamp = $this->getBasecamp();
        $facilities = Facility::where('is_active', true)->get();
        return view('dashboard.basecamp.packages.create', compact('facilities', 'basecamp'));
    }

    public function storePackage(Request $request)
    {
        $basecamp = $this->getBasecamp();
        $isSuperAdmin = auth()->user()->isSuperAdmin();

        $rules = [
            'name' => 'required|string|max:255',
            'type' => 'required|in:reguler,hemat,lengkap,open_trip,private_trip',
            'description' => 'nullable|string',
            'min_participants' => 'required|integer|min:1',
            'max_participants' => 'nullable|integer|min:1',
            'facilities' => 'nullable|array',
            'facilities.*' => 'exists:facilities,id',
            'is_active' => 'nullable|boolean',
        ];

        if ($isSuperAdmin) {
            $rules['price'] = 'required|numeric|min:0';
            $rules['original_price'] = 'nullable|numeric|min:0';
        } else {
            $rules['original_price'] = 'required|numeric|min:0';
            $rules['price'] = 'nullable|numeric|min:0';
        }

        $request->validate($rules);

        $originalPrice = $request->original_price;
        $price = $isSuperAdmin ? $request->price : ($request->filled('price') ? $request->price : $originalPrice);

        $baseSlug = Str::slug($request->name);
        $slug = $baseSlug;
        $counter = 1;
        while (Package::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $package = Package::create([
            'basecamp_id' => $basecamp->id,
            'name' => $request->name,
            'slug' => $slug,
            'type' => $request->type,
            'description' => $request->description,
            'price' => $price,
            'original_price' => $originalPrice,
            'min_participants' => $request->min_participants,
            'max_participants' => $request->max_participants,
            'is_active' => $request->has('is_active') ? true : false,
        ]);

        if ($request->has('facilities')) {
            $package->facilities()->attach($request->facilities);
        }

        return redirect()->route('basecamp.packages')->with('success', 'Paket layanan berhasil ditambahkan.');
    }

    public function editPackage($id)
    {
        $basecamp = $this->getBasecamp();
        $package = Package::where('basecamp_id', $basecamp->id)->where('id', $id)->firstOrFail();
        $facilities = Facility::where('is_active', true)->get();
        $selectedFacilities = $package->facilities->pluck('id')->toArray();

        return view('dashboard.basecamp.packages.edit', compact('package', 'facilities', 'selectedFacilities', 'basecamp'));
    }

    public function updatePackage($id, Request $request)
    {
        $basecamp = $this->getBasecamp();
        $package = Package::where('basecamp_id', $basecamp->id)->where('id', $id)->firstOrFail();
        $isSuperAdmin = auth()->user()->isSuperAdmin();

        $rules = [
            'name' => 'required|string|max:255',
            'type' => 'required|in:reguler,hemat,lengkap,open_trip,private_trip',
            'description' => 'nullable|string',
            'min_participants' => 'required|integer|min:1',
            'max_participants' => 'nullable|integer|min:1',
            'facilities' => 'nullable|array',
            'facilities.*' => 'exists:facilities,id',
            'is_active' => 'nullable|boolean',
        ];

        if ($isSuperAdmin) {
            $rules['price'] = 'required|numeric|min:0';
            $rules['original_price'] = 'nullable|numeric|min:0';
        } else {
            $rules['original_price'] = 'required|numeric|min:0';
            $rules['price'] = 'nullable|numeric|min:0';
        }

        $request->validate($rules);

        $originalPrice = $request->original_price;
        $price = $isSuperAdmin ? $request->price : ($request->filled('price') ? $request->price : $originalPrice);

        $baseSlug = Str::slug($request->name);
        $slug = $baseSlug;
        $counter = 1;
        while (Package::where('slug', $slug)->where('id', '!=', $package->id)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $package->update([
            'name' => $request->name,
            'slug' => $slug,
            'type' => $request->type,
            'description' => $request->description,
            'price' => $price,
            'original_price' => $originalPrice,
            'min_participants' => $request->min_participants,
            'max_participants' => $request->max_participants,
            'is_active' => $request->has('is_active') ? true : false,
        ]);

        $package->facilities()->sync($request->facilities ?? []);

        return redirect()->route('basecamp.packages')->with('success', 'Paket layanan berhasil diperbarui.');
    }

    public function deletePackage($id)
    {
        $basecamp = $this->getBasecamp();
        $package = Package::where('basecamp_id', $basecamp->id)->where('id', $id)->firstOrFail();
        
        $package->facilities()->detach();
        $package->delete();

        return redirect()->route('basecamp.packages')->with('success', 'Paket layanan berhasil dihapus.');
    }

    // Rental Items CRUD
    public function rentalItemsIndex()
    {
        $basecamp = $this->getBasecamp();
        $items = RentalItem::where('basecamp_id', $basecamp->id)->orderBy('name')->get();
        return view('dashboard.basecamp.rental-items.index', compact('items', 'basecamp'));
    }

    public function rentalItemsCreate()
    {
        $basecamp = $this->getBasecamp();
        return view('dashboard.basecamp.rental-items.create', compact('basecamp'));
    }

    public function rentalItemsStore(Request $request)
    {
        $basecamp = $this->getBasecamp();

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_per_day' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'cover_image' => 'nullable|image|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'basecamp_id' => $basecamp->id,
            'name' => $request->name,
            'description' => $request->description,
            'price_per_day' => $request->price_per_day,
            'stock' => $request->stock,
            'is_active' => $request->has('is_active'),
        ];

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = ImageHelper::uploadWebp($request->file('cover_image'), 'rental-items');
        }

        RentalItem::create($data);

        return redirect()->route('basecamp.rental-items.index')->with('success', 'Item rental berhasil ditambahkan.');
    }

    public function rentalItemsEdit($id)
    {
        $basecamp = $this->getBasecamp();
        $item = RentalItem::where('basecamp_id', $basecamp->id)->findOrFail($id);
        return view('dashboard.basecamp.rental-items.edit', compact('item', 'basecamp'));
    }

    public function rentalItemsUpdate($id, Request $request)
    {
        $basecamp = $this->getBasecamp();
        $item = RentalItem::where('basecamp_id', $basecamp->id)->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_per_day' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'cover_image' => 'nullable|image|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $request->name,
            'description' => $request->description,
            'price_per_day' => $request->price_per_day,
            'stock' => $request->stock,
            'is_active' => $request->has('is_active'),
        ];

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = ImageHelper::uploadWebp($request->file('cover_image'), 'rental-items');
            ImageHelper::deleteOld($item->cover_image);
        }

        $item->update($data);

        return redirect()->route('basecamp.rental-items.index')->with('success', 'Item rental berhasil diperbarui.');
    }

    public function rentalItemsDelete($id)
    {
        $basecamp = $this->getBasecamp();
        $item = RentalItem::where('basecamp_id', $basecamp->id)->findOrFail($id);
        ImageHelper::deleteOld($item->cover_image);
        $item->delete();

        return redirect()->route('basecamp.rental-items.index')->with('success', 'Item rental berhasil dihapus.');
    }

    // Quota Management
    public function quota()
    {
        $basecamp = $this->getBasecamp();
        $quotas = Quota::where('basecamp_id', $basecamp->id)
            ->where('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->limit(30)
            ->get();

        return view('dashboard.basecamp.quota', compact('quotas', 'basecamp'));
    }

    public function updateQuota(Request $request)
    {
        $request->validate([
            'date' => 'required|date|after_or_equal:today',
            'quota_limit' => 'required|integer|min:0',
        ]);

        $basecamp = $this->getBasecamp();

        Quota::updateOrCreate(
            ['basecamp_id' => $basecamp->id, 'date' => \Carbon\Carbon::parse($request->date)->startOfDay()],
            ['quota_limit' => $request->quota_limit, 'is_active' => true]
        );

        return back()->with('success', 'Kuota berhasil diperbarui.');
    }

    public function kontak()
    {
        $basecamps = \App\Domain\Basecamp\Models\Basecamp::orderBy('name')
            ->get(['id', 'code', 'name', 'phone', 'phone_owner', 'whatsapp', 'email', 'website', 'is_phone_active', 'is_whatsapp_active', 'is_email_active', 'is_website_active', 'bank_name', 'account_number', 'account_holder', 'status']);

        $users = \App\Domain\Auth\Models\User::whereIn('basecamp_id', $basecamps->pluck('id'))
            ->whereHas('role', fn($r) => $r->where('name', 'admin_basecamp'))
            ->get(['id', 'basecamp_id', 'name', 'email'])
            ->keyBy('basecamp_id');

        return view('dashboard.basecamp.kontak', compact('basecamps', 'users'));
    }

    public function resetPassword(Request $request, $id)
    {
        $user = \App\Domain\Auth\Models\User::where('basecamp_id', $id)
            ->whereHas('role', fn($r) => $r->where('name', 'admin_basecamp'))
            ->firstOrFail();

        $newPassword = \Illuminate\Support\Str::random(10);
        $user->update(['password' => bcrypt($newPassword)]);

        return back()->with('success', "Password untuk {$user->name} berhasil direset. Password baru: <strong>{$newPassword}</strong>");
    }

    public function reviews()
    {
        $basecamp = $this->getBasecamp();
        $reviews = \App\Domain\Review\Models\Review::where('basecamp_id', $basecamp->id)
            ->with(['user', 'booking'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('dashboard.basecamp.reviews.index', compact('basecamp', 'reviews'));
    }

    public function replyReview(Request $request, $id)
    {
        $basecamp = $this->getBasecamp();
        $review = \App\Domain\Review\Models\Review::where('basecamp_id', $basecamp->id)
            ->findOrFail($id);

        $request->validate([
            'reply' => 'required|string|max:1000',
        ]);

        $review->update([
            'reply' => $request->reply,
            'replied_at' => now(),
        ]);

        return back()->with('success', 'Balasan ulasan berhasil disimpan.');
    }

    public function settings()
    {
        $basecamp = $this->getBasecamp();
        $facilities = \App\Domain\Basecamp\Models\Facility::where('is_active', true)->orderBy('name')->get();
        $selectedFacilities = $basecamp->facilities->pluck('id')->toArray();
        return view('dashboard.basecamp.settings', compact('basecamp', 'facilities', 'selectedFacilities'));
    }

    public function updateSettings(Request $request)
    {
        $basecamp = $this->getBasecamp();

        $request->validate([
            'description' => 'nullable|string',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'phone' => 'nullable|string|max:50',
            'phone_owner' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'website' => 'nullable|string|max:150',
            'google_maps_url' => 'nullable|string|max:500',
            'bank_name' => 'nullable|string|max:100',
            'account_number' => 'nullable|string|max:50',
            'account_holder' => 'nullable|string|max:150',
            'logo' => 'nullable|image|max:2048',
            'cover_image' => 'nullable|image|max:2048',
            'facilities' => 'nullable|array',
            'facilities.*' => 'exists:facilities,id',
            'gallery_photos' => 'nullable|array',
            'gallery_photos.*' => 'image|max:2048',
            'video_url' => 'nullable|string|max:500',
        ]);

        $data = [
            'description' => $request->description,
            'address' => $request->address,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'phone' => $request->phone,
            'phone_owner' => $request->phone_owner,
            'whatsapp' => $request->whatsapp,
            'email' => $request->email,
            'website' => $request->website,
            'google_maps_url' => $request->google_maps_url,
            'bank_name' => $request->bank_name,
            'account_number' => $request->account_number,
            'account_holder' => $request->account_holder,
            'is_gallery_active' => $request->has('is_gallery_active') ? true : false,
            'is_phone_active' => $request->has('is_phone_active') ? true : false,
            'is_whatsapp_active' => $request->has('is_whatsapp_active') ? true : false,
            'is_email_active' => $request->has('is_email_active') ? true : false,
            'is_website_active' => $request->has('is_website_active') ? true : false,
            'is_video_active' => $request->has('is_video_active') ? true : false,
            'video_url' => $request->video_url,
        ];

    if ($request->hasFile('cover_image')) {
        $data['cover_image'] = ImageHelper::uploadWebp($request->file('cover_image'), 'basecamps/covers');
        ImageHelper::deleteOld($basecamp->cover_image);
    }

        $basecamp->update($data);
        $basecamp->facilities()->sync($request->facilities ?? []);

        // Upload Gallery Photos
        if ($request->hasFile('gallery_photos')) {
            foreach ($request->file('gallery_photos') as $file) {
                $path = \App\Helpers\ImageHelper::uploadWebp($file, 'basecamps/gallery', quality: 75, maxWidth: 800, maxHeight: 800);
                $basecamp->photos()->create([
                    'path' => $path,
                    'is_cover' => false,
                ]);
            }
        }

        return redirect()->route('basecamp.settings')->with('success', 'Pengaturan profil basecamp berhasil diperbarui.');
    }

    public function deleteGalleryPhoto($id)
    {
        $basecamp = $this->getBasecamp();
        $photo = \App\Domain\Basecamp\Models\BasecampPhoto::where('basecamp_id', $basecamp->id)->findOrFail($id);
        \App\Helpers\ImageHelper::deleteOld($photo->path);
        $photo->delete();
        return redirect()->route('basecamp.settings')->with('success', 'Foto galeri berhasil dihapus.');
    }

    public function toggleActivePackage($id)
    {
        $basecamp = $this->getBasecamp();
        $package = Package::where('basecamp_id', $basecamp->id)->where('id', $id)->firstOrFail();

        $package->update([
            'is_active' => !$package->is_active
        ]);

        return back()->with('success', "Status aktif paket '{$package->name}' berhasil diperbarui.");
    }

    public function notifications()
    {
        $notifications = auth()->user()->notifications()->orderBy('created_at', 'desc')->paginate(20);
        auth()->user()->notifications()->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);
        return view('dashboard.admin.notifications', compact('notifications'));
    }

    public function unreadCount()
    {
        $count = auth()->user()->notifications()->unread()->count();
        return response()->json(['count' => $count]);
    }

    public function downloadForm()
    {
        $path = \App\Domain\Settings\Models\Setting::getValue('form_pendaki_pdf');
        if (!$path || !\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return back()->with('error', 'Formulir belum tersedia. Silakan hubungi admin.');
        }
        return \Illuminate\Support\Facades\Storage::disk('public')->download($path, 'formulir_pernyataan_pendaki.pdf');
    }

    public function sendInvoice($id)
    {
        $basecamp = $this->getBasecamp();
        $booking = Booking::where('basecamp_id', $basecamp->id)
            ->with(['user', 'basecamp'])
            ->findOrFail($id);

        \App\Helpers\NotificationHelper::invoiceSent($booking);

        return back()->with('success', 'Invoice untuk pemesanan ' . $booking->booking_code . ' berhasil dikirim via API Notifikasi WhatsApp/Telegram CS ke pendaki (' . ($booking->user->phone ?: '-') . ')!');
    }

    public function sendTicketInfo($id)
    {
        $basecamp = $this->getBasecamp();
        $booking = Booking::where('basecamp_id', $basecamp->id)
            ->with(['user', 'basecamp'])
            ->findOrFail($id);
        \App\Helpers\NotificationHelper::ticketInfoSent($booking);
        return back()->with('success', 'Informasi E-Tiket untuk pemesanan ' . $booking->booking_code . ' berhasil dikirim via API Notifikasi WhatsApp/Telegram CS ke pendaki (' . ($booking->user->phone ?: '-') . ')!');
    }

    public function rescheduleRequests()
    {
        $basecamp = $this->getBasecamp();

        $requests = Booking::where('basecamp_id', $basecamp->id)
            ->where('reschedule_status', 'pending')
            ->with(['user', 'package', 'members'])
            ->orderBy('rescheduled_at', 'desc')
            ->paginate(20);

        return view('dashboard.basecamp.reschedule-requests', compact('requests'));
    }

    public function approveReschedule($uuid, Request $request)
    {
        $basecamp = $this->getBasecamp();
        $booking = Booking::where('uuid', $uuid)
            ->where('basecamp_id', $basecamp->id)
            ->with(['members'])
            ->firstOrFail();

        if ($booking->reschedule_status !== 'pending') {
            $msg = 'Permintaan reschedule ini sudah diproses.';
            if ($request->wantsJson() || $request->ajax()) return response()->json(['success' => false, 'message' => $msg], 422);
            return back()->with('error', $msg);
        }

        $newDate = $booking->reschedule_requested_to;
        $participantCount = $booking->members->count();
        $oldDate = $booking->check_in_date;

        try {
            DB::transaction(function () use ($booking, $newDate, $participantCount, $basecamp) {
                $newDateStart = \Carbon\Carbon::parse($newDate?->toDateString())->startOfDay();
                $quota = Quota::where('basecamp_id', $booking->basecamp_id)
                    ->whereBetween('date', [$newDateStart, $newDateStart->copy()->endOfDay()])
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
                $oldDateStart = \Carbon\Carbon::parse($booking->check_in_date?->toDateString())->startOfDay();
                $oldQuota = Quota::where('basecamp_id', $booking->basecamp_id)
                    ->whereBetween('date', [$oldDateStart, $oldDateStart->copy()->endOfDay()])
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

                \App\Helpers\NotificationHelper::rescheduleApproved($booking, $basecamp->name);
            });
        } catch (\RuntimeException $e) {
            $msg = $e->getMessage();
            if ($request->wantsJson() || $request->ajax()) return response()->json(['success' => false, 'message' => $msg], 422);
            return back()->with('error', $msg);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('approveReschedule failed: ' . $e->getMessage(), ['uuid' => $uuid]);
            $msg = 'Terjadi kesalahan sistem. Silakan coba lagi.';
            if ($request->wantsJson() || $request->ajax()) return response()->json(['success' => false, 'message' => $msg], 500);
            return back()->with('error', $msg);
        }

        $successMsg = "Reschedule booking {$booking->booking_code} dari {$oldDate->format('d M Y')} ke {$newDate->format('d M Y')} telah disetujui.";
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $successMsg]);
        }

        return redirect()->route('basecamp.booking.reschedule-requests')->with('success', $successMsg);
    }

    public function rejectReschedule($uuid, Request $request)
    {
        $basecamp = $this->getBasecamp();
        $booking = Booking::where('uuid', $uuid)
            ->where('basecamp_id', $basecamp->id)
            ->firstOrFail();

        if ($booking->reschedule_status !== 'pending') {
            $msg = 'Permintaan reschedule ini sudah diproses.';
            if ($request->wantsJson() || $request->ajax()) return response()->json(['success' => false, 'message' => $msg], 422);
            return back()->with('error', $msg);
        }

        $booking->update([
            'reschedule_requested_to' => null,
            'reschedule_status' => 'rejected',
        ]);

        \App\Helpers\NotificationHelper::rescheduleRejected($booking, $basecamp->name);

        $successMsg = "Permintaan reschedule booking {$booking->booking_code} ditolak.";
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $successMsg]);
        }

        return redirect()->route('basecamp.booking.reschedule-requests')->with('success', $successMsg);
    }
}
