<div class="dashboard-sidebar-card space-y-4">
    @php
        $route = Route::currentRouteName();
        $user  = auth()->user();

        // Badge counts — hitung sekali, pakai di seluruh sidebar
        $sidebarUnread        = $user->notifications()->unread()->count();
        $sidebarPendingPay    = 0;
        $sidebarPendingBC     = 0;
        $sidebarReschedule    = 0;
        $sidebarPendingWithdrawal = 0;
        $sidebarRefundRequest = 0;

        if ($user->isSuperAdmin()) {
            $sidebarPendingPay = \App\Domain\Booking\Models\Booking::where('status', 'menunggu_konfirmasi')->count();
            $sidebarPendingBC  = \App\Domain\Basecamp\Models\Basecamp::where('status', 'pending')->count();
            $sidebarReschedule = \App\Domain\Booking\Models\Booking::where('reschedule_status', 'pending')->count();
            $sidebarRefundRequest = \App\Domain\Booking\Models\RefundRequest::where('status', 'pending')->count();
            $sidebarPendingWithdrawal = \App\Domain\Cashback\Models\CashbackWithdrawal::where('status', 'pending')->count();
        } elseif ($user->basecamp_id) {
            $sidebarPendingPay = \App\Domain\Booking\Models\Booking::where('basecamp_id', $user->basecamp_id)
                ->where('status', 'menunggu_konfirmasi')->count();
            $sidebarReschedule = \App\Domain\Booking\Models\Booking::where('basecamp_id', $user->basecamp_id)
                ->where('reschedule_status', 'pending')->count();
        }
    @endphp

    <!-- Profile Section -->
    <div class="dashboard-sidebar-profile">
        <div class="dashboard-sidebar-avatar relative text-white font-outfit text-2xl font-black">
            {{ strtoupper(substr($user->name, 0, 1)) }}
            <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-gede-500 border-2 border-white  animate-pulse" title="Sistem Aktif" style="border-radius: 50%;"></span>
        </div>
        <h3 class="dashboard-sidebar-name">
            @if($user->isSuperAdmin())
                Admin System
            @else
                {{ auth()->user()->basecamp?->name ?? 'Mitra Basecamp' }}
            @endif
        </h3>
        <span class="dashboard-sidebar-role">
            @if($user->isSuperAdmin())
                Pengelola Marketplace
            @else
                {{ auth()->user()->basecamp ? 'Operator ' . auth()->user()->basecamp->name : 'Operator Basecamp' }}
            @endif
        </span>
    </div>

    @if($user->isSuperAdmin())

    {{-- ==================== SUPER ADMIN ==================== --}}
    <div class="space-y-4">
        <!-- 1. Dashboard & Notifikasi -->
        <div class="space-y-1">
            <span class="dashboard-menu-section-title">Dashboard & Notifikasi</span>

            <a href="{{ route('admin.dashboard') }}" class="dashboard-menu-link {{ $route === 'admin.dashboard' ? 'active' : '' }}">
                <i class="fa-solid fa-chart-pie text-base"></i>
                <span>Ringkasan Admin</span>
            </a>

            <a href="{{ route('basecamp.notifications') }}" class="dashboard-menu-link {{ $route === 'basecamp.notifications' ? 'active' : '' }}">
                <i class="fa-solid fa-bell text-base"></i>
                <span>Pusat Notifikasi</span>
                @if($sidebarUnread > 0)
                    <span class="ml-auto sidebar-badge-red text-[9px] font-black px-2 py-0.5 animate-bounce">{{ $sidebarUnread }}</span>
                @endif
            </a>
        </div>

        <!-- 2. Transaksi & Tiket Pendakian -->
        <div class="dashboard-menu-section space-y-1">
            <span class="dashboard-menu-section-title">Transaksi & Tiket</span>

            <a href="{{ route('admin.bookings.all') }}" class="dashboard-menu-link {{ $route === 'admin.bookings.all' ? 'active' : '' }}">
                <i class="fa-solid fa-ticket text-base"></i>
                <span>Pemesanan Tiket</span>
            </a>

            <a href="{{ route('admin.bookings.pending') }}" class="dashboard-menu-link {{ $route === 'admin.bookings.pending' ? 'active' : '' }}">
                <i class="fa-solid fa-money-check-dollar text-base"></i>
                <span>Konfirmasi Bayar</span>
                @if($sidebarPendingPay > 0)
                    <span class="ml-auto sidebar-badge-green text-[9px] font-black px-2 py-0.5">{{ $sidebarPendingPay }}</span>
                @endif
            </a>

            <a href="{{ route('admin.booking.reschedule-requests') }}" class="dashboard-menu-link {{ $route === 'admin.booking.reschedule-requests' ? 'active' : '' }}">
                <i class="fa-solid fa-calendar-clock text-base"></i>
                <span>Permintaan Reschedule</span>
                @if($sidebarReschedule > 0)
                    <span class="ml-auto sidebar-badge-blue text-[9px] font-black px-2 py-0.5">{{ $sidebarReschedule }}</span>
                @endif
            </a>

            <a href="{{ route('basecamp.refund-requests') }}" class="dashboard-menu-link {{ $route === 'basecamp.refund-requests' ? 'active' : '' }}">
                <i class="fa-solid fa-money-bill-transfer text-base"></i>
                <span>Pengajuan Refund</span>
                @if($sidebarRefundRequest > 0)
                    <span class="ml-auto sidebar-badge-yellow text-[9px] font-black px-2 py-0.5">{{ $sidebarRefundRequest }}</span>
                @endif
            </a>
        </div>

        <!-- 3. Keuangan & Reward Program -->
        <div class="dashboard-menu-section space-y-1">
            <span class="dashboard-menu-section-title">Promo, Reward & Cashback</span>

            <a href="{{ route('admin.coupons') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.coupons') ? 'active' : '' }}">
                <i class="fa-solid fa-tags text-base"></i>
                <span>Kode Promo & Kupon</span>
            </a>

            <a href="{{ route('admin.cashback-withdrawals.index') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.cashback-withdrawals') ? 'active' : '' }}">
                <i class="fa-solid fa-wallet text-base"></i>
                <span>Pencairan Cashback Bank</span>
                @if($sidebarPendingWithdrawal > 0)
                    <span class="ml-auto sidebar-badge-yellow text-[9px] font-black px-2 py-0.5">{{ $sidebarPendingWithdrawal }}</span>
                @endif
            </a>

            <a href="{{ route('admin.referral-settings.index') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.referral-settings') ? 'active' : '' }}">
                <i class="fa-solid fa-gift text-base"></i>
                <span>Reward & Referral</span>
            </a>

            <a href="{{ route('admin.reports.daily-revenue') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.reports.daily-revenue') ? 'active' : '' }}">
                <i class="fa-solid fa-chart-line text-base"></i>
                <span>Laporan Harian Revenue</span>
            </a>
        </div>

        <!-- 4. Mitra & Pengguna -->
        <div class="dashboard-menu-section space-y-1">
            <span class="dashboard-menu-section-title">Mitra & Pengguna</span>

            <a href="{{ route('admin.basecamps') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.basecamps') ? 'active' : '' }}">
                <i class="fa-solid fa-campground text-base"></i>
                <span>Kelola Basecamp</span>
                @if($sidebarPendingBC > 0)
                    <span class="ml-auto sidebar-badge-yellow text-[9px] font-black px-2 py-0.5">{{ $sidebarPendingBC }}</span>
                @endif
            </a>

            <a href="{{ route('admin.users') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.users') ? 'active' : '' }}">
                <i class="fa-solid fa-users text-base"></i>
                <span>Kelola Pengguna</span>
            </a>

            <a href="{{ route('basecamp.kontak') }}" class="dashboard-menu-link {{ $route === 'basecamp.kontak' ? 'active' : '' }}">
                <i class="fa-solid fa-address-book text-base"></i>
                <span>Kontak Basecamp</span>
            </a>
        </div>

        <!-- 5. Konten & Informasi Publik -->
        <div class="dashboard-menu-section space-y-1">
            <span class="dashboard-menu-section-title">Konten & Informasi Publik</span>

            <a href="{{ route('admin.trails') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.trails') ? 'active' : '' }}">
                <i class="fa-solid fa-route text-base"></i>
                <span>Jalur Pendakian</span>
            </a>

            <a href="{{ route('admin.facilities') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.facilities') ? 'active' : '' }}">
                <i class="fa-solid fa-list-check text-base"></i>
                <span>Fasilitas Basecamp</span>
            </a>



            <a href="{{ route('admin.faqs') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.faqs') ? 'active' : '' }}">
                <i class="fa-solid fa-circle-question text-base"></i>
                <span>FAQ (Pertanyaan Umum)</span>
            </a>

            <a href="{{ route('admin.why-us') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.why-us') ? 'active' : '' }}">
                <i class="fa-solid fa-award text-base"></i>
                <span>Mengapa Kami</span>
            </a>

            <a href="{{ route('admin.reviews') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.reviews') ? 'active' : '' }}">
                <i class="fa-solid fa-comments text-base"></i>
                <span>Moderasi Ulasan</span>
            </a>

            <a href="{{ route('admin.info-center') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.info-center') ? 'active' : '' }}">
                <i class="fa-solid fa-scale-balanced text-base"></i>
                <span>Informasi & Legal</span>
            </a>

        </div>

        <!-- 6. Sistem & Keamanan -->
        <div class="dashboard-menu-section space-y-1">
            <span class="dashboard-menu-section-title">Sistem & Keamanan</span>

            <a href="{{ route('admin.settings') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.settings') ? 'active' : '' }}">
                <i class="fa-solid fa-gears text-base"></i>
                <span>Pengaturan Platform</span>
            </a>

            <a href="{{ route('admin.maintenance') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.maintenance') ? 'active' : '' }}">
                <i class="fa-solid fa-broom text-base"></i>
                <span>Maintenance & Prune</span>
            </a>

            <a href="{{ route('admin.visitor-stats') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.visitor-stats') ? 'active' : '' }}">
                <i class="fa-solid fa-chart-line text-base"></i>
                <span>Statistik Akses</span>
            </a>

            <a href="{{ route('admin.activity-logs') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.activity-logs') ? 'active' : '' }}">
                <i class="fa-solid fa-clock-rotate-left text-base"></i>
                <span>Activity Logs</span>
            </a>

            <a href="{{ route('admin.profile') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'admin.profile') ? 'active' : '' }}">
                <i class="fa-solid fa-user-gear text-base"></i>
                <span>Edit Profil Saya</span>
            </a>
        </div>
    </div>

    @else

    {{-- ==================== BASECAMP OPERATOR ==================== --}}
    <div class="space-y-4">
        <!-- Menu Utama -->
        <div class="space-y-1">
            <span class="dashboard-menu-section-title">Menu Utama</span>

            <a href="{{ route('basecamp.dashboard') }}" class="dashboard-menu-link {{ $route === 'basecamp.dashboard' ? 'active' : '' }}">
                <i class="fa-solid fa-chart-pie text-base"></i>
                <span>Ringkasan</span>
            </a>

            <a href="{{ route('basecamp.notifications') }}" class="dashboard-menu-link {{ $route === 'basecamp.notifications' ? 'active' : '' }}">
                <i class="fa-solid fa-bell text-base"></i>
                <span>Notifikasi</span>
                @if($sidebarUnread > 0)
                    <span class="ml-auto sidebar-badge-red text-[9px] font-black px-2 py-0.5  animate-bounce">{{ $sidebarUnread }}</span>
                @endif
            </a>
        </div>

        <!-- Pemesanan -->
        <div class="dashboard-menu-section space-y-1">
            <span class="dashboard-menu-section-title">Pemesanan</span>

            <a href="{{ route('basecamp.bookings') }}" class="dashboard-menu-link {{ in_array($route, ['basecamp.bookings', 'basecamp.booking.show']) ? 'active' : '' }}">
                <i class="fa-solid fa-ticket text-base"></i>
                <span>Pemesanan Tiket</span>
                @if($sidebarPendingPay > 0)
                    <span class="ml-auto sidebar-badge-green text-[9px] font-black px-2 py-0.5 ">{{ $sidebarPendingPay }}</span>
                @endif
            </a>

            <a href="{{ route('basecamp.booking.reschedule-requests') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'basecamp.booking.reschedule') ? 'active' : '' }}">
                <i class="fa-solid fa-calendar-clock text-base"></i>
                <span>Reschedule</span>
                @if($sidebarReschedule > 0)
                    <span class="ml-auto sidebar-badge-blue text-[9px] font-black px-2 py-0.5 ">{{ $sidebarReschedule }}</span>
                @endif
            </a>
        </div>

        <!-- Layanan -->
        <div class="dashboard-menu-section space-y-1">
            <span class="dashboard-menu-section-title">Layanan</span>

            <a href="{{ route('basecamp.packages') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'basecamp.packages') ? 'active' : '' }}">
                <i class="fa-solid fa-box text-base"></i>
                <span>Paket Basecamp</span>
            </a>

            <a href="{{ route('basecamp.quota') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'basecamp.quota') ? 'active' : '' }}">
                <i class="fa-solid fa-calendar-check text-base"></i>
                <span>Kuota Harian</span>
            </a>

            <a href="{{ route('basecamp.rental-items.index') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'basecamp.rental-items') ? 'active' : '' }}">
                <i class="fa-solid fa-toolbox text-base"></i>
                <span>Alat Sewa</span>
            </a>
        </div>

        <!-- Pengaturan -->
        <div class="dashboard-menu-section space-y-1">
            <span class="dashboard-menu-section-title">Pengaturan</span>

            <a href="{{ route('basecamp.reviews') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'basecamp.reviews') ? 'active' : '' }}">
                <i class="fa-solid fa-star text-base"></i>
                <span>Ulasan</span>
            </a>

            <a href="{{ route('basecamp.settings') }}" class="dashboard-menu-link {{ Str::startsWith($route, 'basecamp.settings') ? 'active' : '' }}">
                <i class="fa-solid fa-sliders text-base"></i>
                <span>Profil Basecamp</span>
            </a>
        </div>
    </div>

    @endif
</div>
