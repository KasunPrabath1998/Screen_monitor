@echo off
cd /d "%~dp0"
if exist "C:\xampp\php\php.exe" (
    "C:\xampp\php\php.exe" -f "%~dp0worker.php"
) else (
    php -f "%~dp0worker.php"
)
