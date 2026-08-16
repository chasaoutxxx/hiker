@extends('layouts.app')

@section('title', 'Daftar Akun - Gede Booking')

@section('content')
{{-- Shared auth styles via login.blade.php style tag naming convention --}}
<style>
.auth-page-wrap { min-height:calc(100vh - 4rem); display:flex; align-items:stretch; }
.auth-left-panel { display:none; flex:1; background:url('{{ asset("images/gede-pangrango-bg.jpg") }}') center/cover no-repeat; position:relative; overflow:hidden; }
@media(min-width:1024px){ .auth-left-panel{ display:flex; flex-direction:column; justify-content:flex-end; padding:3.5rem; } }
.auth-left-overlay { position:absolute; inset:0; background:linear-gradient(180deg, rgba(1, 45, 29, 0.25) 0%, rgba(1, 45, 29, 0.65) 60%, rgba(1, 45, 29, 0.92) 100%); }
.auth-badge-pill { display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,0.18); backdrop-filter:blur(12px); border:1px solid rgba(255,255,255,0.3); border-radius:100px; padding:7px 16px; font-size:11px; font-weight:800; color:#fff; margin-bottom:1.25rem; box-shadow:0 4px 12px rgba(0,0,0,0.15); }
.auth-right-panel { flex:0 0 100%; display:flex; align-items:center; justify-content:center; background:#f8fafc; padding:2rem 1rem; }
@media(min-width:1024px){ .auth-right-panel{ flex:0 0 520px; } }
.auth-card { background:#fff; border-radius:24px; box-shadow:0 8px 40px rgba(1,45,29,0.10),0 2px 8px rgba(0,0,0,0.04); width:100%; max-width:460px; overflow:hidden; }
.auth-card-header { background:linear-gradient(135deg,#012D1D 0%,#014D33 100%); padding:1rem 1.25rem 0.875rem; position:relative; overflow:hidden; }
.auth-card-header::after { content:''; position:absolute; bottom:-20px; right:-20px; width:120px; height:120px; background:rgba(13,148,136,0.2); border-radius:50%; filter:blur(30px); }
.auth-card-body { padding:1.25rem; }
@media(min-width:1024px){ .auth-card-header{ padding:1.25rem 1.5rem 1rem; } .auth-card-body{ padding:1.75rem 2rem 2rem; } }
.auth-input-group { margin-bottom:0.875rem; }
.auth-label { display:block; font-size:10px; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:5px; }
.auth-input-wrap { position:relative; display:flex; align-items:center; }
.auth-input-icon { position:absolute; left:14px !important; top:50% !important; transform:translateY(-50%) !important; color:#94a3b8 !important; font-size:14px !important; z-index:5 !important; pointer-events:none !important; display:flex !important; align-items:center !important; justify-content:center !important; width:18px !important; height:18px !important; transition:color 0.2s !important; }
.auth-input { width:100% !important; padding-top:11px !important; padding-bottom:11px !important; padding-right:14px !important; padding-left:48px !important; border:1.5px solid #cbd5e1 !important; border-radius:12px !important; font-size:13.5px !important; color:#1e293b !important; background-color:#ffffff !important; transition:all 0.2s !important; outline:none !important; box-sizing:border-box !important; }
.auth-input:focus { border-color:#012D1D !important; background-color:#ffffff !important; box-shadow:0 0 0 3px rgba(1,45,29,0.12) !important; }
.auth-input-pr { padding-right:42px; }
.auth-toggle-pw { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:#94a3b8; font-size:13px; padding:4px; display:flex; align-items:center; transition:color 0.2s; }
.auth-toggle-pw:hover{ color:#475569; }
.auth-submit-btn { width:100%; background:linear-gradient(135deg,#012D1D 0%,#014D33 100%); color:#fff; font-size:14px; font-weight:800; padding:13px; border-radius:12px; border:none; cursor:pointer; transition:all 0.2s; box-shadow:0 4px 14px rgba(1,45,29,0.25); display:flex; align-items:center; justify-content:center; gap:8px; }
.auth-submit-btn:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(1,45,29,0.35); }
.auth-divider { display:flex; align-items:center; gap:12px; margin:1.25rem 0; }
.auth-divider-line { flex:1; height:1px; background:#e2e8f0; }
.auth-divider-text { font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.1em; }
.auth-google-btn { width:100%; border:1.5px solid #e2e8f0; background:#fff; border-radius:12px; padding:11px; font-size:13px; font-weight:700; color:#374151; cursor:pointer; transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:10px; text-decoration:none; }
.auth-google-btn:hover { border-color:#cbd5e1; background:#f8fafc; color:#111; }
.auth-footer-text { text-align:center; font-size:13px; color:#64748b; margin-top:1.25rem; }
.auth-footer-text a { color:#014D33; font-weight:800; text-decoration:none; }
.auth-footer-text a:hover { text-decoration:underline; }
</style>

<div class="auth-page-wrap">
    {{-- Left decorative panel --}}
    <div class="auth-left-panel">
        <div class="auth-left-overlay"></div>

        <div style="position:relative;z-index:2;">
            <div class="auth-badge-pill">
                <i class="fa-solid fa-user-plus text-xs text-amber-300"></i>
                BERGABUNG SEKARANG — GRATIS
            </div>
            <h2 style="font-size:2.5rem;font-weight:900;color:#fff;line-height:1.15;margin-bottom:0.75rem;letter-spacing:-0.02em;">
                Mulai Perjalanan<br>Pendakian Anda
            </h2>
            <p style="font-size:13px;color:rgba(255,255,255,0.85);line-height:1.7;max-width:360px;font-weight:500;">
                Daftar akun untuk memesan tiket pendakian Gunung Gede Pangrango secara online, aman, dan mudah.
            </p>
            <div style="display:flex;gap:2rem;margin-top:2rem;padding-top:1.5rem;border-top:1px solid rgba(255,255,255,0.2);">
                <div><div style="font-size:1.5rem;font-weight:900;color:#fff;">2K+</div><div style="font-size:11px;color:rgba(255,255,255,0.75);font-weight:700;">Pendaki Aktif</div></div>
                <div><div style="font-size:1.5rem;font-weight:900;color:#fff;">5+</div><div style="font-size:11px;color:rgba(255,255,255,0.75);font-weight:700;">Basecamp Mitra</div></div>
                <div><div style="font-size:1.5rem;font-weight:900;color:#fff;">100%</div><div style="font-size:11px;color:rgba(255,255,255,0.75);font-weight:700;">Mitra Booking</div></div>
            </div>
        </div>
    </div>

    {{-- Right: Form --}}
    <div class="auth-right-panel">
        <div class="auth-card">
            <div class="auth-card-header">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:0.4rem;">
                    <i class="fa-solid fa-user-plus" style="color:#fff;font-size:18px;"></i>
                    <h1 style="font-size:1.25rem;font-weight:900;color:#fff;margin:0;">Buat Akun Baru</h1>
                </div>
                <p style="font-size:11px;color:rgba(255,255,255,0.6);margin:0;margin-left:28px;">Isi data di bawah untuk mulai menggunakan layanan.</p>
            </div>

            <div class="auth-card-body">
                @if(session('error'))
                    <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
                @endif
                @if(session('success'))
                    <x-alert type="success" class="mb-4">{{ session('success') }}</x-alert>
                @endif

                <form action="{{ route('register') }}" method="POST">
                    @csrf                    <div class="auth-input-group">
                        <label class="auth-label" for="name">Nama Lengkap</label>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon"><i class="fa-solid fa-user"></i></span>
                            <input type="text" name="name" id="name" value="{{ old('name') }}" required autofocus
                                class="auth-input" placeholder="Nama Lengkap Anda" style="padding-left:48px !important;">
                        </div>
                        @error('name')
                            <p style="color:#e11d48;font-size:11px;font-weight:600;margin-top:4px;">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-input-group">
                        <label class="auth-label" for="email">Alamat Email</label>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" required
                                class="auth-input" placeholder="contoh@domain.com" style="padding-left:48px !important;">
                        </div>
                        @error('email')
                            <p style="color:#e11d48;font-size:11px;font-weight:600;margin-top:4px;">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-input-group">
                        <label class="auth-label" for="phone">Nomor WhatsApp / Telepon</label>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon"><i class="fa-solid fa-phone"></i></span>
                            <input type="text" name="phone" id="phone" value="{{ old('phone') }}" required
                                class="auth-input" placeholder="0812xxxxxxxx" style="padding-left:48px !important;">
                        </div>
                        @error('phone')
                            <p style="color:#e11d48;font-size:11px;font-weight:600;margin-top:4px;">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-input-group">
                        <label class="auth-label" for="password">Kata Sandi</label>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" name="password" id="password" required
                                class="auth-input auth-input-pr toggle-password" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" style="padding-left:48px !important;">
                            <button type="button" class="auth-toggle-pw toggle-password-btn"><i class="fa-regular fa-eye"></i></button>
                        </div>
                        @error('password')
                            <p style="color:#e11d48;font-size:11px;font-weight:600;margin-top:4px;">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="auth-input-group">
                        <label class="auth-label" for="password_confirmation">Konfirmasi Sandi</label>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" name="password_confirmation" id="password_confirmation" required
                                class="auth-input auth-input-pr toggle-password" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" style="padding-left:48px !important;">
                            <button type="button" class="auth-toggle-pw toggle-password-btn"><i class="fa-regular fa-eye"></i></button>
                        </div>
                    </div>

                    <div class="auth-input-group">
                        <label class="auth-label" for="referral_code">Kode Referral <span style="font-weight:500;text-transform:none;font-size:10px;color:#94a3b8;">(opsional)</span></label>
                        <div class="auth-input-wrap">
                            <span class="auth-input-icon"><i class="fa-solid fa-gift"></i></span>
                            <input type="text" name="referral_code" id="referral_code"
                                value="{{ old('referral_code', request('referral_code')) }}"
                                class="auth-input" placeholder="GEDE-XXXXX" style="padding-left:48px !important;">
                        </div>
                        @error('referral_code')
                            <p style="color:#e11d48;font-size:11px;font-weight:600;margin-top:4px;">{{ $message }}</p>
                        @enderror
                    </div>

                    @if(config('services.recaptcha.key'))
                    <div class="mb-4 flex flex-col items-center">
                        <div class="flex justify-center my-1 w-full overflow-x-auto">
                            <div class="transform scale-90 sm:scale-100 origin-center">
                                <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.key') }}"></div>
                            </div>
                        </div>
                        @error('g-recaptcha-response')
                            <p style="color:#e11d48;font-size:11px;font-weight:600;margin-top:4px;text-align:center;">{{ $message }}</p>
                        @enderror
                    </div>
                    @endif

                    <button type="submit" class="auth-submit-btn">
                        <i class="fa-solid fa-user-plus"></i> Daftar Akun
                    </button>
                </form>

                @php
                    $googleAuthActive = \App\Domain\Settings\Models\Setting::getValue('google_auth_active', '0');
                @endphp

                @if($googleAuthActive == '1')
                    <div class="auth-divider">
                        <div class="auth-divider-line"></div>
                        <span class="auth-divider-text">atau</span>
                        <div class="auth-divider-line"></div>
                    </div>
                    <a href="{{ route('auth.google') }}" class="auth-google-btn">
                        <i class="fa-brands fa-google" style="color:#ea4335;font-size:15px;"></i>
                        Daftar dengan Google
                    </a>
                @endif

                <p class="auth-footer-text">
                    Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>
                </p>
                <div style="margin-top:1.5rem;font-size:10.5px;color:#059669;line-height:1.4;text-align:center;">
                    <strong style="display:block;margin-bottom:4px;font-weight:900;">Disclaimer: GEDE BOOKING BUKAN APLIKASI RESMI PEMERINTAH</strong>
                    Platform booking basecamp independen yang menawarkan jasa membantu pendaftaran, penyewaan alat, dan memberikan tempat istirahat sementara.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if(config('services.recaptcha.key'))
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
@endif
<script>
    document.querySelectorAll('.toggle-password-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const wrap = this.closest('.auth-input-wrap');
            const input = wrap.querySelector('.toggle-password');
            const icon = this.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    });
</script>
@endpush
