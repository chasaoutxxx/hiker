# Quick Flutter Build Script - No optimization, faster build
# Usage: .\build_quick.ps1

Write-Host "Quick Build Mode - No R8 Optimization" -ForegroundColor Cyan
Write-Host "APK akan lebih besar (~60MB) tapi build lebih cepat dan aman" -ForegroundColor Yellow

# Clean
Write-Host "`nCleaning..." -ForegroundColor Yellow
flutter clean 2>&1 | Out-Null
Stop-Process -Name "java" -Force -ErrorAction SilentlyContinue
Start-Sleep -Seconds 2

# Build without R8 (much faster, less memory)
Write-Host "`nBuilding APK without optimization..." -ForegroundColor Green
flutter build apk --debug --no-tree-shake-icons

if ($LASTEXITCODE -eq 0) {
    Write-Host "`nBUILD SUCCESS!" -ForegroundColor Green
    Write-Host "APK: build\app\outputs\flutter-apk\app-debug.apk" -ForegroundColor Cyan
    Write-Host "Note: Ini DEBUG build, untuk production gunakan --release" -ForegroundColor Yellow
} else {
    Write-Host "`nBUILD FAILED" -ForegroundColor Red
}

