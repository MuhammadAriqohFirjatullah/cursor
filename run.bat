@echo off
echo ========================================
echo Forest Conservation Document Security System
echo Quick Start Menu
echo ========================================
echo.

:menu
echo Please select an option:
echo.
echo 1. Install Application (First Time)
echo 2. Start Development Server
echo 3. Start with Docker
echo 4. Start Queue Worker
echo 5. View Logs
echo 6. Database Commands
echo 7. Exit
echo.
set /p choice="Enter your choice (1-7): "

if "%choice%"=="1" goto install
if "%choice%"=="2" goto dev
if "%choice%"=="3" goto docker
if "%choice%"=="4" goto queue
if "%choice%"=="5" goto logs
if "%choice%"=="6" goto database
if "%choice%"=="7" goto exit
goto menu

:install
echo.
echo Starting installation...
call install.bat
goto menu

:dev
echo.
echo Starting development server...
echo Server will be available at: http://localhost:8000
echo Press Ctrl+C to stop the server
echo.
php artisan serve --host=0.0.0.0 --port=8000
goto menu

:docker
echo.
echo Starting Docker services...
docker-compose up -d
echo.
echo Services started! Application available at: http://localhost
echo.
echo To view logs: docker-compose logs -f
echo To stop: docker-compose down
echo.
pause
goto menu

:queue
echo.
echo Starting queue worker...
echo This will process document encryption, virus scanning, etc.
echo Press Ctrl+C to stop the worker
echo.
php artisan queue:work --verbose --tries=3 --timeout=90
goto menu

:logs
echo.
echo Viewing application logs...
echo Press Ctrl+C to exit
echo.
tail -f storage/logs/laravel.log
goto menu

:database
echo.
echo Database Commands:
echo.
echo 1. Run Migrations
echo 2. Seed Database
echo 3. Reset Database
echo 4. Back to Main Menu
echo.
set /p dbchoice="Enter your choice (1-4): "

if "%dbchoice%"=="1" (
    echo Running migrations...
    php artisan migrate
    pause
    goto database
)
if "%dbchoice%"=="2" (
    echo Seeding database...
    php artisan db:seed
    pause
    goto database
)
if "%dbchoice%"=="3" (
    echo Resetting database...
    php artisan migrate:fresh --seed
    pause
    goto database
)
if "%dbchoice%"=="4" goto menu
goto database

:exit
echo.
echo Thank you for using Forest Conservation Document Security System!
echo.
pause
exit
