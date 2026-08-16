@echo off
echo ========================================
echo Flutter Clean Build Script
echo ========================================
echo.

echo Step 1: Cleaning build cache...
call clean_build.bat

echo Step 2: Getting dependencies...
flutter pub get
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: Failed to get dependencies!
    pause
    exit /b 1
)

echo.
echo Step 3: Running flutter analyze...
flutter analyze
if %ERRORLEVEL% NEQ 0 (
    echo WARNING: Analyzer found issues
) else (
    echo SUCCESS: No issues found
)

echo.
echo ========================================
echo Rebuild Complete!
echo ========================================
echo.
echo You can now run:
echo - flutter run (to run on device)
echo - flutter build apk --debug (to build APK)
echo.
