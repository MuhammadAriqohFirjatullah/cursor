@echo off
echo ========================================
echo Forest Conservation Document Security System
echo Stopping Docker Services
echo ========================================
echo.

echo Stopping all Docker services...
docker-compose down

if %errorlevel% neq 0 (
    echo ERROR: Failed to stop Docker services!
    pause
    exit /b 1
)

echo.
echo All Docker services stopped successfully!
echo.
echo To start again, run: docker-start.bat
echo.
pause
