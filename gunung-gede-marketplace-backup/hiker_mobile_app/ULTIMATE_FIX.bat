@echo off
echo ========================================
echo ULTIMATE FIX - Corrupted Cache
echo ========================================
echo.

echo This will fix the corrupted shared_preferences cache
echo.
pause

echo [Step 1/8] Stopping Gradle daemon...
cd android
call gradlew.bat --stop 2>nul
cd ..
echo Done.
echo.

echo [Step 2/8] Deleting corrupted cache files...
echo Deleting: %LOCALAPPDATA%\Pub\Cache\hosted\pub.dev\shared_preferences*
rmdir /s /q "%LOCALAPPDATA%\Pub\Cache\hosted\pub.dev\shared_preferences_android-2.4.23" 2>nul
rmdir /s /q "%LOCALAPPDATA%\Pub\Cache\hosted\pub.dev\shared_preferences_android-2.3.2" 2>nul
rmdir /s /q "%LOCALAPPDATA%\Pub\Cache\hosted\pub.dev\shared_preferences_android-2.3.3" 2>nul
echo Done.
echo.

echo [Step 3/8] Cleaning Flutter project...
call flutter clean
echo Done.
echo.

echo [Step 4/8] Deleting build folders...
if exist "build" rmdir /s /q "build" 2>nul
if exist "android\.gradle" rmdir /s /q "android\.gradle" 2>nul
if exist "android\build" rmdir /s /q "android\build" 2>nul
if exist "android\app\build" rmdir /s /q "android\app\build" 2>nul
if exist ".dart_tool" rmdir /s /q ".dart_tool" 2>nul
echo Done.
echo.

echo [Step 5/8] Deleting pubspec.lock...
if exist "pubspec.lock" del /f /q "pubspec.lock" 2>nul
echo Done.
echo.

echo [Step 6/8] Getting fresh dependencies (this may take a while)...
call flutter pub get
if %errorlevel% neq 0 (
    echo.
    echo ERROR: Failed to get dependencies!
    echo Try manually: flutter pub cache repair
    pause
    exit /b 1
)
echo Done.
echo.

echo [Step 7/8] Cleaning Gradle cache...
cd android
call gradlew.bat clean 2>nul
cd ..
echo Done.
echo.

echo [Step 8/8] Verifying setup...
call flutter doctor
echo.

echo ========================================
echo FIX COMPLETE!
echo ========================================
echo.
echo Now try: flutter run
echo.
echo If it still fails, run: flutter pub cache repair
echo.
pause
