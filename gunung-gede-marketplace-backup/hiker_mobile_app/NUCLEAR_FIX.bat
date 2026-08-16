@echo off
echo ========================================
echo NUCLEAR FIX - Delete All Pub Cache
echo ========================================
echo.
echo WARNING: This will delete ALL Flutter dependencies
echo and re-download everything (takes 5-10 minutes)
echo.
echo Press Ctrl+C to cancel, or
pause

echo.
echo [1/6] Stopping Gradle daemon...
cd android
call gradlew.bat --stop 2>nul
cd ..
echo Done.
echo.

echo [2/6] Cleaning Flutter project...
call flutter clean
echo Done.
echo.

echo [3/6] Deleting pubspec.lock...
if exist "pubspec.lock" del /f /q "pubspec.lock"
echo Done.
echo.

echo [4/6] DELETING ENTIRE PUB CACHE...
echo This will take a moment...
call flutter pub cache clean
echo Done.
echo.

echo [5/6] Downloading ALL dependencies (this takes 5-10 minutes)...
call flutter pub get
if %errorlevel% neq 0 (
    echo.
    echo ERROR: Failed to download dependencies!
    echo Check your internet connection and try again.
    pause
    exit /b 1
)
echo Done.
echo.

echo [6/6] Verifying Flutter setup...
call flutter doctor
echo.

echo ========================================
echo NUCLEAR FIX COMPLETE!
echo ========================================
echo.
echo Now try: flutter run
echo.
pause
