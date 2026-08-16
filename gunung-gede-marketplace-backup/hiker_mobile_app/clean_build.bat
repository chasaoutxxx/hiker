@echo off
echo ========================================
echo Cleaning Flutter Build Cache
echo ========================================
echo.

echo [1/5] Deleting build folder...
if exist build (
    rmdir /s /q build
    echo     - build folder deleted
) else (
    echo     - build folder not found
)

echo [2/5] Deleting .dart_tool folder...
if exist .dart_tool (
    rmdir /s /q .dart_tool
    echo     - .dart_tool folder deleted
) else (
    echo     - .dart_tool folder not found
)

echo [3/5] Deleting android\.gradle folder...
if exist android\.gradle (
    rmdir /s /q android\.gradle
    echo     - android\.gradle folder deleted
) else (
    echo     - android\.gradle folder not found
)

echo [4/5] Deleting android\app\build folder...
if exist android\app\build (
    rmdir /s /q android\app\build
    echo     - android\app\build folder deleted
) else (
    echo     - android\app\build folder not found
)

echo [5/5] Deleting pubspec.lock...
if exist pubspec.lock (
    del /f /q pubspec.lock
    echo     - pubspec.lock deleted
) else (
    echo     - pubspec.lock not found
)

echo.
echo ========================================
echo Clean completed successfully!
echo ========================================
echo.
echo Next steps:
echo 1. Run: flutter pub get
echo 2. Run: flutter build apk --debug
echo.
