@echo off
echo ========================================
echo Forest Conservation Document Security System
echo Starting Application...
echo ========================================
echo.

echo Checking if application is installed...
if not exist .env (
    echo Application not installed yet!
    echo Running installation...
    call install.bat
    if %errorlevel% neq 0 (
        echo Installation failed!
        pause
        exit /b 1
    )
)

echo.
echo Starting Laravel development server...
echo.
echo ========================================
echo Application Information:
echo ========================================
echo URL: http://localhost:8000
echo.
echo Default Users:
echo - Admin: admin@forest-conservation.com / admin123
echo - Researcher: researcher@forest-conservation.com / researcher123
echo - Auditor: auditor@forest-conservation.com / auditor123
echo.
echo ========================================
echo.
echo Press Ctrl+C to stop the server
echo.

php artisan serve --host=0.0.0.0 --port=8000
