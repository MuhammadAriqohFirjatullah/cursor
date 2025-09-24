@echo off
echo ========================================
echo Forest Conservation Document Security System
echo Installation Script
echo ========================================
echo.

echo [1/8] Installing Composer dependencies...
composer install
if %errorlevel% neq 0 (
    echo ERROR: Composer install failed!
    pause
    exit /b 1
)

echo.
echo [2/8] Setting up environment file...
if not exist .env (
    copy env.example .env
    echo Environment file created from example
) else (
    echo Environment file already exists
)

echo.
echo [3/8] Generating application key...
php artisan key:generate
if %errorlevel% neq 0 (
    echo ERROR: Key generation failed!
    pause
    exit /b 1
)

echo.
echo [4/8] Creating storage directories...
if not exist storage\app\documents mkdir storage\app\documents
if not exist storage\app\encrypted mkdir storage\app\encrypted
if not exist storage\app\thumbnails mkdir storage\app\thumbnails
if not exist storage\app\exports mkdir storage\app\exports
if not exist storage\framework\cache mkdir storage\framework\cache
if not exist storage\framework\sessions mkdir storage\framework\sessions
if not exist storage\framework\views mkdir storage\framework\views

echo.
echo [5/8] Setting storage permissions...
icacls storage /grant Everyone:F /T
icacls bootstrap\cache /grant Everyone:F /T

echo.
echo [6/8] Running database migrations...
php artisan migrate
if %errorlevel% neq 0 (
    echo ERROR: Migration failed! Please check your database configuration.
    pause
    exit /b 1
)

echo.
echo [7/8] Seeding database with default data...
php artisan db:seed
if %errorlevel% neq 0 (
    echo ERROR: Seeding failed!
    pause
    exit /b 1
)

echo.
echo [8/8] Creating storage link...
php artisan storage:link
if %errorlevel% neq 0 (
    echo WARNING: Storage link creation failed, but continuing...
)

echo.
echo ========================================
echo Installation completed successfully!
echo ========================================
echo.
echo Default users created:
echo - Admin: admin@forest-conservation.com / admin123
echo - Researcher: researcher@forest-conservation.com / researcher123
echo - Auditor: auditor@forest-conservation.com / auditor123
echo.
echo To start the application:
echo 1. Run: php artisan serve
echo 2. Open: http://localhost:8000
echo.
echo Or use Docker:
echo 1. Run: docker-compose up -d
echo 2. Open: http://localhost
echo.
pause
