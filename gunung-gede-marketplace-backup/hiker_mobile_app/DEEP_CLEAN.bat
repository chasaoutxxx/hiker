@echo off
echo ============================================================
echo DEEP CLEAN - Flutter Build Cache
echo ============================================================
echo.
echo This will delete ALL build-related folders and files.
echo Press Ctrl+C now to cancel, or
pause

echo.
echo [Step 1/7] Stopping Flutter/Dart processes...
taskkill /F /IM dart.exe 2>nul
taskkill /F /IM flutter.exe 2>nul
taskkill /F /IM flutter_tools.exe 2>nul
echo     Done.

echo.
echo [Step 2/7] Waiting 2 seconds for processes to terminate...
timeout /t 2 /nobreak >nul
echo     Done.

echo.
echo [Step 3/7] Deleting .dart_tool folder...
if exist .dart_tool (
    rmdir /s /q .dart_tool 2>nul
    echo     - .dart_tool deleted
) else (
    echo     - .dart_tool not found
)

echo.
echo [Step 4/7] Deleting build folder...
if exist build (
    rmdir /s /q build 2>nul
    echo     - build deleted
) else (
    echo     - build not found
)

echo.
echo [Step 5/7] Deleting android build caches...
if exist android\.gradle (
    rmdir /s /q android\.gradle 2>nul
    echo     - android\.gradle deleted
)
if exist android\app\build (
    rmdir /s /q android\app\build 2>nul
    echo     - android\app\build deleted
)
if exist android\.gradle (
    rmdir /s /q android\.gradle 2>nul
    echo     - android\.gradle deleted
)
if exist .gradle (
    rmdir /s /q .gradle 2>nul
    echo     - .gradle deleted
)
echo     Done.

echo.
echo [Step 6/7] Deleting pubspec.lock...
if exist pubspec.lock (
    del /f /q pubspec.lock 2>nul
    echo     - pubspec.lock deleted
) else (
    echo     - pubspec.lock not found
)

echo.
echo [Step 7/7] Running flutter clean...
flutter clean
echo     Done.

echo.
echo ============================================================
echo DEEP CLEAN COMPLETED!
echo ============================================================
echo.
echo Next steps:
echo   1. flutter pub get
echo   2. flutter pub cache repair (if errors persist)
echo   3. flutter run
echo.
echo Press any key to continue...
pause >nul
