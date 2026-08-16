@extends('layouts.app')

@section('title', 'Profil Saya - GEDEBOOKING')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="dash-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.user.sidebar" col-class="dash-sidebar-col" />

        <div class="dash-main-col">
            <div class="card">
                <h2 class="text-lg font-black font-outfit text-gede-700 mb-5 flex items-center gap-2">
                    <i class="fa-solid fa-user-cog text-gede-500"></i> Profil Saya
                </h2>

                <div id="profileAlert" class="hidden mb-4 p-3  text-xs font-bold"></div>

                <form id="profileForm" onsubmit="submitProfileAjax(event)" method="POST" action="{{ route('user.profile.update') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @csrf

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                        <p class="error-text text-rose-600 text-[10px] font-semibold mt-1 hidden" data-field="name"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                        <p class="error-text text-rose-600 text-[10px] font-semibold mt-1 hidden" data-field="email"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">No. Telepon</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                        <p class="error-text text-rose-600 text-[10px] font-semibold mt-1 hidden" data-field="phone"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">NIK (KTP)</label>
                        <input type="text" name="nik" value="{{ old('nik', $user->nik) }}" placeholder="16 digit NIK" class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                        <p class="error-text text-rose-600 text-[10px] font-semibold mt-1 hidden" data-field="nik"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Tanggal Lahir</label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $user->date_of_birth ? \Carbon\Carbon::parse($user->date_of_birth)->format('Y-m-d') : '') }}" class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                        <p class="error-text text-rose-600 text-[10px] font-semibold mt-1 hidden" data-field="date_of_birth"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Jenis Kelamin</label>
                        <select name="gender" class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500">
                            <option value="">Pilih</option>
                            <option value="male" {{ $user->gender == 'male' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="female" {{ $user->gender == 'female' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                        <p class="error-text text-rose-600 text-[10px] font-semibold mt-1 hidden" data-field="gender"></p>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Alamat</label>
                        <textarea name="address" rows="2" class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">{{ old('address', $user->address) }}</textarea>
                        <p class="error-text text-rose-600 text-[10px] font-semibold mt-1 hidden" data-field="address"></p>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Instagram</label>
                        <input type="text" name="instagram" value="{{ old('instagram', $user->instagram) }}" placeholder="@username" class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                    </div>



                    <div class="sm:col-span-2 border-t border-slate-100 pt-4 mt-2">
                        <h3 class="text-sm font-bold text-slate-700 mb-3 flex items-center gap-2">
                            <i class="fa-solid fa-building-columns text-gede-500"></i> Informasi Bank (Untuk Pencairan Dana)
                        </h3>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Bank</label>
                        <input type="text" name="bank_name" value="{{ old('bank_name', $user->bank_name) }}" placeholder="BCA / Mandiri / BRI" class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">No. Rekening</label>
                        <input type="text" name="bank_account" value="{{ old('bank_account', $user->bank_account) }}" placeholder="Nomor rekening" class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Atas Nama</label>
                        <input type="text" name="bank_holder" value="{{ old('bank_holder', $user->bank_holder) }}" placeholder="Nama pemilik rekening" class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                    </div>

                    <div class="sm:col-span-2 border-t border-slate-100 pt-4 mt-2">
                        <h3 class="text-sm font-bold text-slate-700 mb-3 flex items-center gap-2">
                            <i class="fa-solid fa-phone-volume text-gede-500"></i> Kontak Darurat
                        </h3>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama</label>
                        <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $user->emergency_contact_name) }}" class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">No. Telepon</label>
                        <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $user->emergency_contact_phone) }}" class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Hubungan</label>
                        <input type="text" name="emergency_contact_relation" value="{{ old('emergency_contact_relation', $user->emergency_contact_relation) }}" placeholder="Orang Tua / Saudara / Teman" class="w-full border border-slate-200  px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                    </div>

                    <div class="sm:col-span-2 border-t border-slate-100 pt-4 mt-2">
                        <h3 class="text-sm font-bold text-slate-700 mb-3 flex items-center gap-2">
                            <i class="fa-solid fa-bell text-gede-500"></i> Preferensi Notifikasi
                        </h3>
                    </div>

                    <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <label class="flex items-center gap-3 bg-slate-50 border border-slate-200  px-4 py-3 cursor-pointer hover:bg-slate-100 transition">
                            <input type="checkbox" name="notif_in_app" value="1" {{ $user->notif_in_app ? 'checked' : '' }} class="w-4 h-4 text-gede-600  focus:ring-gede-500">
                            <div>
                                <span class="text-xs font-bold text-slate-700 block">In-App</span>
                                <span class="text-[10px] text-slate-500">Notifikasi di dashboard</span>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 bg-slate-50 border border-slate-200  px-4 py-3 cursor-pointer hover:bg-slate-100 transition">
                            <input type="checkbox" name="notif_email" value="1" {{ $user->notif_email ? 'checked' : '' }} class="w-4 h-4 text-gede-600  focus:ring-gede-500">
                            <div>
                                <span class="text-xs font-bold text-slate-700 block">Email</span>
                                <span class="text-[10px] text-slate-500">Notifikasi via email</span>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 bg-slate-50 border border-slate-200  px-4 py-3 cursor-pointer hover:bg-slate-100 transition">
                            <input type="checkbox" name="notif_whatsapp" value="1" {{ $user->notif_whatsapp ? 'checked' : '' }} class="w-4 h-4 text-gede-600  focus:ring-gede-500">
                            <div>
                                <span class="text-xs font-bold text-slate-700 block">WhatsApp</span>
                                <span class="text-[10px] text-slate-500">Notifikasi via WhatsApp</span>
                            </div>
                        </label>
                    </div>

                    <div class="sm:col-span-2 border-t border-slate-100 pt-4 mt-2">
                        <h3 class="text-sm font-bold text-slate-700 mb-3 flex items-center gap-2">
                            <i class="fa-solid fa-lock text-gede-500"></i> Ubah Password
                        </h3>
                        <p class="text-[11px] text-slate-500 mb-3">Kosongkan jika tidak ingin mengubah password.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Password Saat Ini <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="password" name="current_password" class="toggle-password w-full border border-slate-200  pr-10 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                            <button type="button" class="toggle-password-btn absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        <p class="error-text text-rose-600 text-[10px] font-semibold mt-1 hidden" data-field="current_password"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Password Baru</label>
                        <div class="relative">
                            <input type="password" name="password" class="toggle-password w-full border border-slate-200  pr-10 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                            <button type="button" class="toggle-password-btn absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        <p class="error-text text-rose-600 text-[10px] font-semibold mt-1 hidden" data-field="password"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Konfirmasi Password Baru</label>
                        <div class="relative">
                            <input type="password" name="password_confirmation" class="toggle-password w-full border border-slate-200  pr-10 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                            <button type="button" class="toggle-password-btn absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="sm:col-span-2 flex justify-end pt-2">
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                            <i class="fa-solid fa-save"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
            

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function submitProfileAjax(e) {
        e.preventDefault();
        const form = document.getElementById('profileForm');
        const btn = form.querySelector('button[type="submit"]');
        const alertBox = document.getElementById('profileAlert');

        // Clear previous errors
        document.querySelectorAll('.error-text').forEach(el => el.classList.add('hidden'));
        alertBox.classList.add('hidden');

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';
        }

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: new FormData(form)
        })
        .then(async r => {
            const data = await r.json();
            if (!r.ok) {
                // Show validation errors per field
                if (data.errors) {
                    for (const field in data.errors) {
                        const errorEl = document.querySelector(`.error-text[data-field="${field}"]`);
                        if (errorEl) {
                            errorEl.textContent = data.errors[field][0];
                            errorEl.classList.remove('hidden');
                        }
                    }
                    // Show summary alert
                    alertBox.className = 'mb-4 p-3  text-xs font-bold bg-rose-50 border border-rose-200 text-rose-700';
                    alertBox.textContent = data.message || 'Mohon perbaiki kesalahan di atas.';
                    alertBox.classList.remove('hidden');
                } else {
                    alertBox.className = 'mb-4 p-3  text-xs font-bold bg-rose-50 border border-rose-200 text-rose-700';
                    alertBox.textContent = data.message || 'Gagal memperbarui profil.';
                    alertBox.classList.remove('hidden');
                }
                return;
            }
            if (data.success) {
                alertBox.className = 'mb-4 p-3  text-xs font-bold bg-gede-50 border border-gede-200 text-gede-700';
                alertBox.textContent = data.message || 'Profil berhasil diperbarui.';
                alertBox.classList.remove('hidden');
                setTimeout(() => { alertBox.classList.add('hidden'); }, 5000);
            }
        })
        .catch(err => {
            alertBox.className = 'mb-4 p-3  text-xs font-bold bg-rose-50 border border-rose-200 text-rose-700';
            alertBox.textContent = 'Terjadi kesalahan koneksi server.';
            alertBox.classList.remove('hidden');
        })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-save"></i> Simpan Perubahan';
            }
        });
    }

    document.querySelectorAll('.toggle-password-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.closest('.relative').querySelector('.toggle-password');
            const icon = this.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-regular', 'fa-eye');
                icon.classList.add('fa-regular', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-regular', 'fa-eye-slash');
                icon.classList.add('fa-regular', 'fa-eye');
            }
        });
    });
</script>
@endpush
