@echo off
echo ========================================
echo Forest Conservation Document Security System
echo Queue Worker
echo ========================================
echo.

echo Starting queue worker for document processing...
echo This will process document encryption, virus scanning, etc.
echo.
echo Press Ctrl+C to stop the worker
echo.

php artisan queue:work --verbose --tries=3 --timeout=90
