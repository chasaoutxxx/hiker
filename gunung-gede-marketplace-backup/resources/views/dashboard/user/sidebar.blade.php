<div class="dashboard-sidebar-card space-y-1.5">
    <div class="dashboard-sidebar-profile">
        <div class="dashboard-sidebar-avatar text-white font-outfit text-2xl font-black">
            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
        </div>
        <h3 class="dashboard-sidebar-name">{{ auth()->user()->name }}</h3>
        <span class="dashboard-sidebar-role">Akun Pendaki</span>
    </div>
    <a href="{{ route('user.index') }}" class="dashboard-menu-link {{ request()->routeIs('user.index') ? 'active' : '' }}">
        <i class="fa-solid fa-map-location-dot text-base w-5 text-center"></i>
        <span>Riwayat Booking</span>
    </a>
    <a href="{{ route('user.profile') }}" class="dashboard-menu-link {{ request()->routeIs('user.profile') ? 'active' : '' }}">
        <i class="fa-solid fa-id-card text-base w-5 text-center"></i>
        <span>Profil Saya</span>
    </a>
    <a href="{{ route('user.wishlists') }}" class="dashboard-menu-link {{ request()->routeIs('user.wishlists') ? 'active' : '' }}">
        <i class="fa-solid fa-heart text-base"></i>
        <span>Wishlist</span>
    </a>
    <a href="{{ route('user.referral') }}" class="dashboard-menu-link {{ request()->routeIs('user.referral') ? 'active' : '' }}">
        <i class="fa-solid fa-gift text-base"></i>
        <span>Referral & Bonus</span>
    </a>
    <a href="{{ route('user.notifications') }}" class="dashboard-menu-link justify-between {{ request()->routeIs('user.notifications') ? 'active' : '' }}">
        <div class="flex items-center gap-3">
            <i class="fa-solid fa-campground text-base w-5 text-center"></i>
            <span>Notifikasi</span>
        </div>
        @php
            $unreadCount = auth()->user()->notifications()->unread()->count();
        @endphp
        @if($unreadCount > 0)
            <span id="userNotifBadge" class="bg-rose-500 text-white text-[10px] font-bold px-2 py-0.5 ">{{ $unreadCount }}</span>
        @else
            <span id="userNotifBadge" class="bg-rose-500 text-white text-[10px] font-bold px-2 py-0.5 " style="display:none"></span>
        @endif
    </a>
    <a href="{{ route('public.trails.index') }}" class="dashboard-menu-link {{ request()->routeIs('public.trails.index') ? 'active' : '' }}">
        <i class="fa-solid fa-route text-base w-5 text-center"></i>
        <span>Jelajahi Jalur</span>
    </a>
</div>

@push('scripts')
<script>
    (function () {
        const badge = document.getElementById('userNotifBadge');
        if (!badge) return;
        let timer;
        async function refreshUnread() {
            try {
                const res = await fetch('{{ route('user.notifications.unread') }}', {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                });
                if (!res.ok) return;
                const data = await res.json();
                const count = parseInt(data.count || 0, 10);
                badge.textContent = count;
                badge.style.display = count > 0 ? '' : 'none';
            } catch (e) { /* keep previous state */ }
        }
        function schedule() {
            clearTimeout(timer);
            timer = setTimeout(async () => { await refreshUnread(); schedule(); }, 30000);
        }
        schedule();
    })();
</script>
@endpush
