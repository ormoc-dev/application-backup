@echo off
REM Setup Windows Task Scheduler for Automatic Backups
REM Run this as Administrator

echo ========================================
echo application-backup Automatic Backup Setup
echo ========================================
echo.

REM Get the script directory and calculate paths
set SCRIPT_DIR=%~dp0
set PROJECT_DIR=%SCRIPT_DIR%..
set SCRIPT_PATH=%PROJECT_DIR%\api\controller\run_scheduled_backups.php

REM Try common XAMPP paths
set PHP_PATH=C:\xampp\php\php.exe
if not exist "%PHP_PATH%" (
    set PHP_PATH=C:\Program Files\xampp\php\php.exe
)
if not exist "%PHP_PATH%" (
    set PHP_PATH=D:\xampp\php\php.exe
)

echo Checking PHP path...
if not exist "%PHP_PATH%" (
    echo.
    echo ERROR: PHP not found at common XAMPP locations.
    echo.
    echo Please edit this file and set the correct PHP path.
    echo Or install XAMPP at: C:\xampp
    echo.
    echo Current script path: %SCRIPT_PATH%
    echo.
    pause
    exit /b 1
)

echo PHP found at: %PHP_PATH%
echo Script path: %SCRIPT_PATH%
echo Project directory: %PROJECT_DIR%
echo.

echo Creating Windows Scheduled Task...
echo Task will run every hour to check for due backups.
echo.

REM Create the scheduled task that runs every hour
schtasks /Create /TN "application-backup Backup" /TR "\"%PHP_PATH%\" \"%SCRIPT_PATH%\"" /SC HOURLY /ST 00:00 /RU SYSTEM /F

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ========================================
    echo SUCCESS! Task created successfully.
    echo ========================================
    echo.
    echo The backup system will now check every hour for scheduled backups.
    echo.
    echo Next steps:
    echo 1. Open Task Scheduler
    echo 2. Find "application-backup Backup" task
    echo 3. Right-click -^> Properties
    echo 4. Go to Triggers tab -^> Edit
    echo 5. Check "Repeat task every: 1 hour(s)"
    echo 6. Set "for a duration of:" to "Indefinitely"
    echo 7. Click OK
    echo.
    echo Your scheduled backups will now run automatically!
    echo.
) else (
    echo.
    echo ERROR: Failed to create task.
    echo.
    echo Make sure you're running as Administrator:
    echo Right-click this file -^> Run as Administrator
    echo.
)

pause

