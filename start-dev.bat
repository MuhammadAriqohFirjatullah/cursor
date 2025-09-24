@echo off
echo ========================================
echo Forest Conservation Document Security System
echo Development Server
echo ========================================
echo.

echo Starting Laravel development server...
echo Server will be available at: http://localhost:8000
echo.
echo Press Ctrl+C to stop the server
echo.

php artisan serve --host=0.0.0.0 --port=8000
