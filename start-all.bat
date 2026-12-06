@echo off
title PrintHub - Start All Services

echo ========================================
echo   PrintHub - Starting All Services
echo ========================================
echo.

start "Auth Service (8001)" cmd /k "cd /d %~dp0auth-service && php artisan serve --port=8001"
echo [OK] Auth Service started on port 8001

start "Catalog Service (8002)" cmd /k "cd /d %~dp0catalog-service && php artisan serve --port=8002"
echo [OK] Catalog Service started on port 8002

start "Order Service (8003)" cmd /k "cd /d %~dp0order-service && php artisan serve --port=8003"
echo [OK] Order Service started on port 8003

start "File Service (8004)" cmd /k "cd /d %~dp0file-service && php artisan serve --port=8004"
echo [OK] File Service started on port 8004

start "Payment Service (8005)" cmd /k "cd /d %~dp0payment-service && php artisan serve --port=8005"
echo [OK] Payment Service started on port 8005

start "Stock Service (8006)" cmd /k "cd /d %~dp0stock-service && php artisan serve --port=8006"
echo [OK] Stock Service started on port 8006

start "Web Frontend (8000)" cmd /k "cd /d %~dp0web-frontend && php artisan serve --port=8000"
echo [OK] Web Frontend started on port 8000

echo.
echo ========================================
echo   Semua layanan sudah berjalan!
echo ========================================
echo   Web Frontend    : http://127.0.0.1:8000
echo   Auth Service    : http://127.0.0.1:8001
echo   Catalog Service : http://127.0.0.1:8002
echo   Order Service   : http://127.0.0.1:8003
echo   File Service    : http://127.0.0.1:8004
echo   Payment Service : http://127.0.0.1:8005
echo   Stock Service   : http://127.0.0.1:8006
echo ========================================
echo.
echo Tekan sembarang tombol untuk menutup semua layanan...
pause >nul

taskkill /FI "WINDOWTITLE eq Web Frontend (8000)*" /F >nul 2>&1
taskkill /FI "WINDOWTITLE eq Auth Service (8001)*" /F >nul 2>&1
taskkill /FI "WINDOWTITLE eq Catalog Service (8002)*" /F >nul 2>&1
taskkill /FI "WINDOWTITLE eq Order Service (8003)*" /F >nul 2>&1
taskkill /FI "WINDOWTITLE eq File Service (8004)*" /F >nul 2>&1
taskkill /FI "WINDOWTITLE eq Payment Service (8005)*" /F >nul 2>&1
taskkill /FI "WINDOWTITLE eq Stock Service (8006)*" /F >nul 2>&1

echo Semua layanan dihentikan.
