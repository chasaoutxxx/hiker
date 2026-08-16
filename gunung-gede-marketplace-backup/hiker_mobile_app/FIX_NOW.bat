@echo off
echo ====================================
echo Flutter Build Fix Script
echo ====================================
echo.

echo [1/7] Stopping Gradle daemon...
cd android
call gradlew.bat --stop
cd ..
echo Done.
echo.

echo [2/7] Cleaning Flutter project...
call flutter clean
echo Done.
echo.

echo [3/7] Cleaning Gradle...
cd android
call gradlew.bat clean
cd ..
echo Done.
echo.

echo [4/7] Deleting build folders...
if exist "build" rmdir /s /q "build"
if exist "android\.gradle" rmdir /s /q "android\.gradle"
if exist "android\build" rmdir /s /q "android\build"
if exist "android\app\build" rmdir /s /q "android\app\build"
if exist ".dart_tool" rmdir /s /q ".dart_tool"
echo Done.
echo.

echo [5/7] Cleaning pub cache...
call flutter pub cache clean
echo Done.
echo.

echo [6/7] Getting fresh dependencies...
call flutter pub get
echo Done.
echo.

echo [7/7] Analyzing project...
call flutter analyze --suggestions
echo Done.
echo.

echo ====================================
echo Fix Complete!
echo ====================================
echo.
echo Now you can run: flutter run
echo.
pause
