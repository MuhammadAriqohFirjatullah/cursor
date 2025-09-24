@echo off
echo ========================================
echo Forest Conservation Document Security System
echo Docker Setup
echo ========================================
echo.

echo Checking if Docker is installed...
docker --version >nul 2>&1
if %errorlevel% neq 0 (
    echo ERROR: Docker is not installed or not in PATH!
    echo Please install Docker Desktop from: https://www.docker.com/products/docker-desktop
    pause
    exit /b 1
)

echo Docker is installed!
echo.

echo Checking if application is configured...
if not exist .env (
    echo Setting up environment file...
    copy env.example .env
    php artisan key:generate
    echo Environment file created!
)

echo.
echo Starting Docker services...
echo This may take a few minutes on first run...
echo.

docker-compose up -d

if %errorlevel% neq 0 (
    echo ERROR: Failed to start Docker services!
    echo Please check your Docker installation and try again.
    pause
    exit /b 1
)

echo.
echo Waiting for services to start...
timeout /t 10 /nobreak >nul

echo.
echo Setting up database...
docker-compose exec app php artisan migrate --seed

if %errorlevel% neq 0 (
    echo WARNING: Database setup failed, but continuing...
)

echo.
echo ========================================
echo Application Started Successfully!
echo ========================================
echo.
echo Services:
echo - Web Server: http://localhost
echo - MySQL: localhost:3306
echo - Redis: localhost:6379
echo - ClamAV: localhost:3310
echo.
echo Default Users:
echo - Admin: admin@forest-conservation.com / admin123
echo - Researcher: researcher@forest-conservation.com / researcher123
echo - Auditor: auditor@forest-conservation.com / auditor123
echo.
echo ========================================
echo.
echo Useful Commands:
echo - View logs: docker-compose logs -f
echo - Stop services: docker-compose down
echo - Restart services: docker-compose restart
echo - Access container: docker-compose exec app bash
echo.
echo Press any key to continue...
pause >nul
