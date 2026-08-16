@extends('layouts.app')

@section('title', 'Lupa Kata Sandi - Gede Booking')

@section('content')
<style>
.auth-centered-wrap { min-height:calc(100vh - 4rem); display:flex; align-items:center; justify-content:center; background:#f8fafc; padding:2rem 1rem; }
.auth-centered-card { background:#fff; border-radius:24px; box-shadow:0 8px 40px rgba(1,45,29,0.10),0 2px 8px rgba(0,0,0,0.04); width:100%; max-width:400px; overflow:hidden; }
.auth-card-header { background:linear-gradient(135deg,#012D1D 0%,#014D33 100%); padding:1rem 1.25rem 0.875rem; position:relative; overflow:hidden; }
.auth-card-header::after { content:''; position:absolute; bottom:-20px; right:-20px; width:120px; height:120px; background:rgba(13,148,136,0.2); border-radius:50%; filter:blur(30px); }
.auth-icon-circle { width:36px; height:36px; background:rgba(255,255,255,0.15); border-radius:10px; display:flex; align-items:center; justify-content:center; margin-bottom:0.5rem; }
.auth-card-body { padding:1.25rem; }
.auth-label { display:block; font-size:10px; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:5px; }
.auth-input-wrap { position:relative; margin-bottom:1.25rem; display:flex; align-items:center; }
.auth-input-icon { position:absolute !important; left:14px !important; top:50% !important; transform:translateY(-50%) !important; color:#94a3b8 !important; font-size:14px !important; z-index:5 !important; pointer-events:none !important; display:flex !important; align-items:center !important; justify-content:center !important; width:18px !important; height:18px !important; transition:color 0.2s !important; }
.auth-input { width:100% !important; padding:11px 14px 11px 48px !important; border:1.5px solid #e2e8f0 !important; border-radius:12px !important; font-size:14px !important; color:#1e293b !important; background:#f8fafc !important; transition:all 0.2s !important; outline:none !important; box-sizing:border-box !important; }
.auth-input:focus { border-color:#012D1D; background:#fff; box-shadow:0 0 0 3px rgba(1,45,29,0.08); }
.auth-submit-btn { width:100%; background:linear-gradient(135deg,#012D1D 0%,#014D33 100%); color:#fff; font-size:14px; font-weight:800; padding:13px; border-radius:12px; border:none; cursor:pointer; transition:all 0.2s; box-shadow:0 4px 14px rgba(1,45,29,0.25); display:flex; align-items:center; justify-content:center; gap:8px; }
.auth-submit-btn:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(1,45,29,0.35); }
.auth-back-link { display:inline-flex; align-items:center; gap:6px; font-size:12px; color:#64748b; font-weight:600; text-decoration:none; margin-top:1.25rem; transition:color 0.2s; }
.auth-back-link:hover { color:#012D1D; }
</style>

<div class="auth-centered-wrap">
    <div class="auth-centered-card">
        <div class="auth-card-header">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:0.4rem;">
                <i class="fa-solid fa-key" style="color:#fff;font-size:18px;"></i>
                <h1 style="font-size:1.35rem;font-weight:900;color:#fff;margin:0;">Lupa Kata Sandi?</h1>
            </div>
            <p style="font-size:12px;color:rgba(255,255,255,0.6);margin:0;line-height:1.5;">
                Masukkan email Anda — kode OTP akan dikirim melalui WhatsApp & Email.
            </p>
        </div>

        <div class="auth-card-body">
            @if(session('success'))
                <x-alert type="success" class="mb-5">{{ session('success') }}</x-alert>
            @endif
            @if(session('error'))
                <x-alert type="error" class="mb-5">{{ session('error') }}</x-alert>
            @endif

            <form action="{{ route('password.email') }}" method="POST">
                @csrf

                <label class="auth-label" for="email">Alamat Email</label>
                <div class="auth-input-wrap">
                    <span class="auth-input-icon"><i class="fa-solid fa-envelope"></i></span>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                        class="auth-input" placeholder="contoh@domain.com" style="padding-left:48px !important;">
                </div>
                @error('email')
                    <p style="color:#e11d48;font-size:11px;font-weight:600;margin-top:-12px;margin-bottom:12px;">{{ $message }}</p>
                @enderror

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
                    <i class="fa-solid fa-paper-plane"></i> Kirim Kode OTP
                </button>
            </form>

            <div style="text-align:center;margin-top:1.25rem;">
                <a href="{{ route('login') }}" class="auth-back-link">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i> Kembali ke Halaman Masuk
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if(config('services.recaptcha.key'))
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
@endif
@endpush