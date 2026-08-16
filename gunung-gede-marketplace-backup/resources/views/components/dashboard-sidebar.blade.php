@props(['sidebar', 'colClass' => 'dash-sidebar-col'])

<!-- Mobile Sidebar Toggle (fixed di bawah navbar) -->
<div class="lg:hidden fixed top-16 left-0 right-0 z-[45] bg-white/95 backdrop-blur-sm border-b border-slate-100 px-4 py-2 shadow-sm">
    <button type="button" onclick="toggleMobileSidebar()" class="btn-ghost btn-sm flex items-center gap-2">
        <i class="fa-solid fa-bars"></i> Menu
    </button>
</div>
<!-- Spacer biar konten nggak ketimpa -->
<div class="lg:hidden h-12"></div>

<!-- Desktop Sidebar Column -->
<div class="{{ $colClass }}">
    @include($sidebar)
</div>

<!-- Mobile Sidebar Overlay -->
<div id="mobileSidebar" class="hidden fixed inset-0 z-[70] lg:hidden">
    <div class="absolute inset-0 bg-slate-950/40 backdrop-blur-sm" onclick="toggleMobileSidebar()"></div>
    <div class="absolute left-0 top-0 bottom-0 w-72 max-w-[85vw] overflow-y-auto bg-white shadow-2xl">
        <div class="flex justify-end p-3">
            <button type="button" onclick="toggleMobileSidebar()" class="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-500 transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        @include($sidebar)
    </div>
</div>

@push('scripts')
<script>
function toggleMobileSidebar() {
    const el = document.getElementById('mobileSidebar');
    if (!el) return;
    el.classList.toggle('hidden');
}
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('#mobileSidebar a[href]').forEach(function(link) {
        link.addEventListener('click', function() {
            var el = document.getElementById('mobileSidebar');
            if (el) el.classList.add('hidden');
        });
    });
});
</script>
@endpush
