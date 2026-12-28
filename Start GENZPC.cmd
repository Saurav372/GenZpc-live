@echo off
cd /d "%~dp0"
echo Storefront http://127.0.0.1:8000/
echo Admin http://127.0.0.1:8000/admin
php artisan shop:local
if errorlevel 1 pause
