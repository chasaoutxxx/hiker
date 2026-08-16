# ============================================================
# build_safe.ps1 - SAFE Flutter APK Build (anti-restart PC)
#
# WHY THIS EXISTS:
#   PC restart saat build APK = Kernel-Power Event 41 dengan
#   BugcheckCode 0 -> trip DAYA/THERMAL saat CPU full load
#   (bukan BSOD). Build Flutter memakai semua 12 thread CPU
#   sekaligus -> beban listrik & panas melonjak -> PC mati/reset.
#
# SOLUSI DI SCRIPT INI:
#   1. Batasi jumlah core yang dipakai build (ProcessorAffinity)
#      -> beban daya & panas jauh lebih rendah
#   2. Batasi thread Java (Gradle/Kotlin) - anti overload CPU
#   3. Prioritas proses BelowNormal - tidak mengganggu sistem
#   4. [Jika run sebagai Administrator] Otomatis cap kecepatan
#      CPU maksimum ke 80% selama build, lalu kembalikan lagi
#      setelah selesai. Ini langkah paling ampuh.
#   5. TANPA `flutter clean` -> build incremental = lebih cepat
#      dan lebih singkat bebannya.
#
# CARA PAKAI:
#   Normal:        powershell -ExecutionPolicy Bypass -File build_safe.ps1
#   Paling ampuh:  klik kanan PowerShell -> "Run as administrator",
#                  lalu jalankan script ini (agar CPU throttle aktif).
# ============================================================

$ErrorActionPreference = 'Continue'

Write-Host "=============================================" -ForegroundColor Cyan
Write-Host " SAFE FLUTTER BUILD (anti-restart)" -ForegroundColor Cyan
Write-Host "=============================================" -ForegroundColor Cyan

# ----------------------------------------------------------
# [1/5] Hitung batas core & mask affinity
# ----------------------------------------------------------
$logicalCpus = [Environment]::ProcessorCount
# Pakai maksimal 6 core (atau setengah dari total, mana yg lebih kecil)
$affinityCpus = [Math]::Max(2, [Math]::Min(6, [int][Math]::Ceiling($logicalCpus / 2)))
$affinityMask = 0
for ($i = 0; $i -lt $affinityCpus; $i++) { $affinityMask = $affinityMask -bor (1 -shl $i) }
Write-Host "  CPU: $logicalCpus logical cores" -ForegroundColor Gray
Write-Host "  Build dibatasi ke $affinityCpus core (anti overload daya/panas)" -ForegroundColor Yellow

# ----------------------------------------------------------
# [2/5] Batasi thread Java (Gradle/Kotlin)
# ----------------------------------------------------------
# Hanya batasi jumlah thread - jangan batasi Metaspace (bisa bikin Android Lint OOM)
$env:JAVA_TOOL_OPTIONS = "-XX:ActiveProcessorCount=$affinityCpus"
Write-Host "  Java dibatasi: $affinityCpus thread" -ForegroundColor Gray

# ----------------------------------------------------------
# [3/5] Matikan daemon lama (bebaskan RAM sebelum build)
# ----------------------------------------------------------
Write-Host "`n[1/5] Menghentikan daemon Gradle/Dart lama..." -ForegroundColor Yellow
Stop-Process -Name "java" -Force -ErrorAction SilentlyContinue
Stop-Process -Name "dart" -Force -ErrorAction SilentlyContinue
Start-Sleep -Seconds 3
Write-Host "  Selesai." -ForegroundColor Gray

# ----------------------------------------------------------
# [4/5] (Opsional) Throttle kecepatan CPU - butuh Administrator
# ----------------------------------------------------------
$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
$planGuid = (powercfg /getactivescheme | Select-String -Pattern '([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})' | Select-Object -First 1).Matches[0].Groups[1].Value
$subgroup = '54533251-82be-4824-96c1-47b60b740d00'   # SCHEME_PROCESSOR
$setting  = '0cc5b647-c1df-4637-891a-dec35c318583'   # PROCTHROTTLEMAX (max processor state)
$restoreMax = $null

if ($isAdmin -and $planGuid) {
    Write-Host "`n[2/5] Mode Administrator DETECTED -> menurunkan kecepatan CPU ke 80% selama build..." -ForegroundColor Yellow
    # Baca nilai maksimum processor state sekarang (query scheme+subgroup, format 2 arg)
    $q = (powercfg /query $planGuid $subgroup) -join "`n"
    $m = [regex]::Match($q, 'PROCTHROTTLEMAX[\s\S]*?Current AC Power Setting Index: 0x([0-9a-fA-F]+)')
    if ($m.Success) {
        $restoreMax = [Convert]::ToInt32($m.Groups[1].Value, 16)
        if ($restoreMax -gt 80) {
            powercfg /setacvalueindex $planGuid $subgroup $setting 80 | Out-Null
            powercfg /setactive $planGuid | Out-Null
            Write-Host "  CPU max state: $restoreMax% -> 80% (akan dikembalikan setelah build)" -ForegroundColor Gray
        } else {
            Write-Host "  CPU sudah dibatasi ($restoreMax%) - tidak diubah." -ForegroundColor Gray
            $restoreMax = $null
        }
    } else {
        Write-Host "  Gagal membaca setting CPU - lanjut tanpa throttle." -ForegroundColor DarkGray
    }
} else {
    Write-Host "`n[2/5] BUKAN Administrator -> skip throttle CPU (opsional)." -ForegroundColor DarkGray
    Write-Host "  Tip: jalankan PowerShell sebagai Administrator agar CPU di-throttle otomatis." -ForegroundColor DarkGray
}

# ----------------------------------------------------------
# [5/5] Build APK release (incremental, tanpa clean)
# ----------------------------------------------------------
Write-Host "`n[3/5] Membangun APK release (10-15 menit, incremental)..." -ForegroundColor Green
Write-Host "  Tips: tutup aplikasi berat (browser/Android Studio) selama build." -ForegroundColor Cyan

$build = $null
try {
    $build = Start-Process -FilePath "flutter" -ArgumentList "build","apk","--release","--no-tree-shake-icons" -NoNewWindow -PassThru

    # Terapkan affinity + priority ke semua proses Java selama build berjalan
    Write-Host "  Menerapkan batas core & priority ke proses build..." -ForegroundColor Gray
    while (-not $build.HasExited) {
        Get-Process -Name "java" -ErrorAction SilentlyContinue | ForEach-Object {
            try {
                if (-not $_.HasExited) {
                    $_.ProcessorAffinity = $affinityMask
                    $_.PriorityClass = [System.Diagnostics.ProcessPriorityClass]::BelowNormal
                }
            } catch { }
        }
        Start-Sleep -Seconds 2
    }

    # Pastikan ExitCode terbaca (PowerShell quirk: perlu WaitForExit/Refresh)
    $build.WaitForExit()

    if ($build.ExitCode -eq 0) {
        Write-Host "`nBUILD SUCCESS!" -ForegroundColor Green
        Write-Host "  APK: build\app\outputs\flutter-apk\app-release.apk" -ForegroundColor Cyan
    } else {
        Write-Host "`nBUILD FAILED (exit code $($build.ExitCode))" -ForegroundColor Red
    }
} catch {
    Write-Host "`nBUILD ERROR: $_" -ForegroundColor Red
} finally {
    # Kembalikan power plan ke semula
    if ($restoreMax -ne $null) {
        powercfg /setacvalueindex $planGuid $subgroup $setting $restoreMax | Out-Null
        powercfg /setactive $planGuid | Out-Null
        Write-Host "`n  Power plan dikembalikan ke $restoreMax%." -ForegroundColor Gray
    }
}

# ----------------------------------------------------------
# Ringkasan & pengecekan hardware
# ----------------------------------------------------------
Write-Host ""
Write-Host "=============================================" -ForegroundColor Cyan
Write-Host " SELESAI" -ForegroundColor Cyan
Write-Host "=============================================" -ForegroundColor Cyan

if ($build -and $build.ExitCode -ne 0) {
    Write-Host ""
    Write-Host "Jika PC masih restart walaupun pakai script ini, penyebabnya HARDWARE:" -ForegroundColor Yellow
    Write-Host "  1. PSU (power supply) lemah/rusak - cek watt & ganti jika perlu" -ForegroundColor Yellow
    Write-Host "  2. Suhu CPU/VRM overheating - bersihkan debu, ganti thermal paste" -ForegroundColor Yellow
    Write-Host "  3. RAM tidak stabil (EXPO/XMP) - matikan EXPO di BIOS, tes dengan memtest86" -ForegroundColor Yellow
    Write-Host "  4. Cek suhu saat build dengan HWiNFO64 (max CPU temp harus di bawah 90C)" -ForegroundColor Yellow
}
Write-Host ""
Write-Host "Done!" -ForegroundColor Green
