# Fix Build Issues Script
# Run this in PowerShell: .\fix_build.ps1

Write-Host "=== Flutter Build Fix Script ===" -ForegroundColor Green
Write-Host ""

# Step 1: Clean Pub Cache
Write-Host "Step 1: Cleaning pub cache..." -ForegroundColor Yellow
flutter pub cache clean
if ($?) {
    Write-Host "✓ Cache cleaned" -ForegroundColor Green
} else {
    Write-Host "✗ Cache clean failed - continuing..." -ForegroundColor Red
}
Write-Host ""

# Step 2: Repair Pub Cache
Write-Host "Step 2: Repairing pub cache..." -ForegroundColor Yellow
flutter pub cache repair
if ($?) {
    Write-Host "✓ Cache repaired" -ForegroundColor Green
} else {
    Write-Host "✗ Cache repair failed - continuing..." -ForegroundColor Red
}
Write-Host ""

# Step 3: Clean Flutter Project
Write-Host "Step 3: Cleaning Flutter project..." -ForegroundColor Yellow
flutter clean
if ($?) {
    Write-Host "✓ Flutter cleaned" -ForegroundColor Green
} else {
    Write-Host "✗ Flutter clean failed" -ForegroundColor Red
    exit 1
}
Write-Host ""

# Step 4: Clean Gradle
Write-Host "Step 4: Cleaning Gradle..." -ForegroundColor Yellow
cd android
if (Test-Path ".\gradlew.bat") {
    .\gradlew.bat clean
    if ($?) {
        Write-Host "✓ Gradle cleaned" -ForegroundColor Green
    } else {
        Write-Host "✗ Gradle clean failed" -ForegroundColor Red
    }
} else {
    Write-Host "✗ gradlew.bat not found" -ForegroundColor Red
}
cd ..
Write-Host ""

# Step 5: Delete build folders
Write-Host "Step 5: Deleting build folders..." -ForegroundColor Yellow
if (Test-Path "build") {
    Remove-Item -Recurse -Force "build"
    Write-Host "✓ Deleted build/" -ForegroundColor Green
}
if (Test-Path "android\.gradle") {
    Remove-Item -Recurse -Force "android\.gradle"
    Write-Host "✓ Deleted android/.gradle/" -ForegroundColor Green
}
if (Test-Path "android\build") {
    Remove-Item -Recurse -Force "android\build"
    Write-Host "✓ Deleted android/build/" -ForegroundColor Green
}
if (Test-Path "android\app\build") {
    Remove-Item -Recurse -Force "android\app\build"
    Write-Host "✓ Deleted android/app/build/" -ForegroundColor Green
}
Write-Host ""

# Step 6: Get dependencies
Write-Host "Step 6: Getting Flutter dependencies..." -ForegroundColor Yellow
flutter pub get
if ($?) {
    Write-Host "✓ Dependencies installed" -ForegroundColor Green
} else {
    Write-Host "✗ Failed to get dependencies" -ForegroundColor Red
    exit 1
}
Write-Host ""

# Step 7: Check for issues
Write-Host "Step 7: Analyzing project..." -ForegroundColor Yellow
flutter analyze --suggestions
Write-Host ""

Write-Host "=== Fix Complete ===" -ForegroundColor Green
Write-Host ""
Write-Host "Now try: flutter run" -ForegroundColor Cyan
