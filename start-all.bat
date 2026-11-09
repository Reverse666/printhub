@echo off
title PrintHub - Start All Services

echo ========================================
echo   PrintHub - Starting All Services
echo ========================================
echo.

start "Auth Service (8001)" cmd /k "cd /d %~dp0auth-service && php artisan serve --port=8001"

echo [OK] Auth Service started on port 8001

echo.
echo ========================================
echo   Semua layanan sudah berjalan!
echo ========================================
echo   Auth Service   : http://127.0.0.1:8001
echo ========================================
echo.
echo Tekan sembarang tombol untuk menutup semua layanan...
pause >nul

taskkill /FI "WINDOWTITLE eq Auth Service (8001)*" /F >nul 2>&1

echo Semua layanan dihentikan.
