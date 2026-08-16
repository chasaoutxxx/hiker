# Flutter Clean & Rebuild Script (PowerShell)
# Usage: .\rebuild.ps1

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Flutter Clean Build Script (PowerShell)" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Step 1: Clean build cache
Write-Host "Step 1: Cleaning build cache..." -ForegroundColor Yellow
Write-Host ""

$foldersToDelete = @(
    "build",
    ".dart_tool",
    "android\.gradle",
    "android\app\build",
    ".gradle"
)

foreach ($folder in $foldersToDelete) {
    if (Test-Path $folder) {
        Write-Host "  - Deleting $folder..." -ForegroundColor Gray
        Remove-Item -Recurse -Force $folder -ErrorAction SilentlyContinue
        Write-Host "    ✓ Deleted" -ForegroundColor Green
    } else {
        Write-Host "  - $folder not found (OK)" -ForegroundColor Gray
    }
}

if (Test-Path "pubspec.lock") {
    Write-Host "  - Deleting pubspec.lock..." -ForegroundColor Gray
    Remove-Item -Force "pubspec.lock" -ErrorAction SilentlyContinue
    Write-Host "    ✓ Deleted" -ForegroundColor Green
}

Write-Host ""
Write-Host "✓ Clean completed!" -ForegroundColor Green
Write-Host ""

# Step 2: Get dependencies
Write-Host "Step 2: Getting dependencies..." -ForegroundColor Yellow
Write-Host ""

try {
    flutter pub get
    if ($LASTEXITCODE -eq 0) {
        Write-Host ""
        Write-Host "✓ Dependencies installed successfully!" -ForegroundColor Green
    } else {
        Write-Host ""
        Write-Host "⚠ Warning: flutter pub get returned non-zero exit code" -ForegroundColor Yellow
    }
} catch {
    Write-Host ""
    Write-Host "✗ Error getting dependencies: $_" -ForegroundColor Red
    exit 1
}

Write-Host ""

# Step 3: Run analyzer (optional)
Write-Host "Step 3: Running flutter analyze..." -ForegroundColor Yellow
Write-Host ""

try {
    flutter analyze
    if ($LASTEXITCODE -eq 0) {
        Write-Host ""
        Write-Host "✓ No issues found!" -ForegroundColor Green
    } else {
        Write-Host ""
        Write-Host "⚠ Analyzer found some issues (check output above)" -ForegroundColor Yellow
    }
} catch {
    Write-Host ""
    Write-Host "⚠ Warning: flutter analyze failed" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Rebuild Complete!" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Next steps:" -ForegroundColor White
Write-Host "  1. flutter run             (run on device/emulator)" -ForegroundColor Gray
Write-Host "  2. flutter build apk       (build release APK)" -ForegroundColor Gray
Write-Host "  3. flutter build apk --debug  (build debug APK)" -ForegroundColor Gray
Write-Host ""
