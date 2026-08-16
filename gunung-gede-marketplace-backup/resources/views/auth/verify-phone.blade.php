@extends('layouts.app')

@section('title', 'Verifikasi WhatsApp - Gede Booking')

@section('content')
<style>
.auth-centered-wrap { min-height:calc(100vh - 4rem); display:flex; align-items:center; justify-content:center; background:#f8fafc; padding:2rem 1rem; }
.auth-centered-card { background:#fff; border-radius:24px; box-shadow:0 12px 40px rgba(1,45,29,0.12),0 4px 12px rgba(0,0,0,0.04); width:100%; max-width:420px; overflow:hidden; border:1px solid rgba(226,232,240,0.8); }
.auth-card-header { background:linear-gradient(135deg,#012D1D 0%,#0D9488 100%); padding:1.5rem 1.5rem 1.25rem; position:relative; overflow:hidden; text-align:center; }
.auth-card-header::after { content:''; position:absolute; bottom:-30px; right:-30px; width:140px; height:140px; background:rgba(204,251,241,0.15); border-radius:50%; filter:blur(25px); }
.auth-icon-circle { width:48px; height:48px; background:rgba(255,255,255,0.15); backdrop-filter:blur(10px); border-radius:14px; display:inline-flex; align-items:center; justify-content:center; margin-bottom:0.75rem; border:1px solid rgba(255,255,255,0.25); color:#fff; font-size:20px; box-shadow:0 4px 12px rgba(0,0,0,0.1); }
.auth-card-body { padding:1.5rem; }
.auth-label { display:block; font-size:10px; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:8px; text-align:center; }

.otp-box-group { display:flex; gap:8px; justify-content:center; margin:1rem 0 1.5rem; }
.otp-box { width:44px; height:52px; text-align:center; font-size:20px; font-weight:800; font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; border:2px solid #cbd5e1; border-radius:14px; background:#ffffff; color:#012D1D; transition:all 0.2s cubic-bezier(0.4, 0, 0.2, 1); outline:none; box-shadow:0 2px 4px rgba(0,0,0,0.02); }
.otp-box:focus { border-color:#0D9488; background:#f0fdf4; box-shadow:0 0 0 4px rgba(13, 148, 136, 0.18); transform:translateY(-2px); }
.otp-box.filled { border-color:#012D1D; background:#f8fafc; }

.auth-submit-btn { width:100%; background:linear-gradient(135deg,#012D1D 0%,#0D9488 100%); color:#fff; font-size:14px; font-weight:800; padding:13px; border-radius:12px; border:none; cursor:pointer; transition:all 0.2s; box-shadow:0 4px 14px rgba(1,45,29,0.25); display:flex; align-items:center; justify-content:center; gap:8px; }
.auth-submit-btn:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(1,45,29,0.35); }
.auth-secondary-btn { width:100%; border:1.5px solid #e2e8f0; background:#fff; border-radius:12px; padding:11px; font-size:13px; font-weight:700; color:#374151; cursor:pointer; transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:8px; margin-top:10px; }
.auth-secondary-btn:hover { border-color:#012D1D; color:#012D1D; background:#f0fdf4; }
</style>

<div class="auth-centered-wrap">
    <div class="auth-centered-card">
        <div class="auth-card-header">
            <h1 style="font-size:1.35rem;font-weight:900;color:#fff;margin:0 0 0.4rem;">Verifikasi Kode OTP</h1>
            <p style="font-size:12px;color:rgba(255,255,255,0.85);margin:0;line-height:1.5;">
                Masukkan 6 digit kode OTP yang terkirim ke WhatsApp Anda.
            </p>
        </div>

        <div class="auth-card-body">
            @if(session('success'))
                <x-alert type="success" class="mb-4">{{ session('success') }}</x-alert>
            @endif
            @if(session('error'))
                <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
            @endif

            <form action="{{ route('verify.phone.submit') }}" method="POST" id="otpForm">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <input type="hidden" name="otp" id="otp" value="{{ old('otp') }}">

                <label class="auth-label">Masukkan 6 Digit Kode OTP</label>
                
                <div class="otp-box-group">
                    <input type="text" class="otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autofocus autocomplete="off">
                    <input type="text" class="otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                    <input type="text" class="otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                    <input type="text" class="otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                    <input type="text" class="otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                    <input type="text" class="otp-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off">
                </div>

                @error('otp')
                    <p style="color:#e11d48;font-size:11px;font-weight:600;text-align:center;margin-top:-8px;margin-bottom:14px;">{{ $message }}</p>
                @enderror

                <button type="submit" class="auth-submit-btn">
                    <i class="fa-solid fa-check-circle"></i> Verifikasi OTP Sekarang
                </button>
            </form>

            <form action="{{ route('verify.phone.resend') }}" method="POST" class="mt-2">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <button type="submit" class="auth-secondary-btn">
                    <i class="fa-solid fa-rotate-right text-xs"></i> Kirim Ulang Kode OTP
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const boxes = document.querySelectorAll('.otp-box');
    const hiddenOtp = document.getElementById('otp');

    function syncOtp() {
        let val = '';
        boxes.forEach(b => val += b.value);
        hiddenOtp.value = val;
    }

    boxes.forEach((box, index) => {
        box.addEventListener('input', function(e) {
            let val = e.target.value.replace(/[^0-9]/g, '');
            e.target.value = val ? val[val.length - 1] : '';

            if (e.target.value) {
                box.classList.add('filled');
                if (index < boxes.length - 1) {
                    boxes[index + 1].focus();
                }
            } else {
                box.classList.remove('filled');
            }
            syncOtp();
        });

        box.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' && !box.value && index > 0) {
                boxes[index - 1].focus();
            }
        });

        box.addEventListener('paste', function(e) {
            e.preventDefault();
            let pasteData = (e.clipboardData || window.clipboardData).getData('text').trim().replace(/[^0-9]/g, '');
            if (pasteData) {
                for (let i = 0; i < boxes.length; i++) {
                    if (i < pasteData.length) {
                        boxes[i].value = pasteData[i];
                        boxes[i].classList.add('filled');
                    }
                }
                syncOtp();
                if (pasteData.length >= boxes.length) {
                    boxes[boxes.length - 1].focus();
                } else {
                    boxes[pasteData.length].focus();
                }
            }
        });
    });
});
</script>
@endsection
