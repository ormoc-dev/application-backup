@echo off
REM ========================================
REM application-backup - ONE-CLICK AUTO SETUP
REM ========================================
REM This sets up AUTOMATIC backups that run at scheduled times
REM WITHOUT needing to click "Run" button!
REM
REM IMPORTANT: Right-click this file and select "Run as Administrator"
REM ========================================

echo.
echo ========================================
echo application-backup - AUTOMATIC BACKUP SETUP
echo ========================================
echo.
echo This will set up automatic backups that run at scheduled times.
echo NO CLICKING NEEDED - Backups run automatically!
echo.

REM Get paths
set SCRIPT_DIR=%~dp0
set PROJECT_DIR=%SCRIPT_DIR%..
set SCRIPT_PATH=%PROJECT_DIR%\api\controller\auto_check_schedules.php

REM Find PHP
set PHP_PATH=C:\xampp\php\php.exe
if not exist "%PHP_PATH%" set PHP_PATH=C:\Program Files\xampp\php\php.exe
if not exist "%PHP_PATH%" set PHP_PATH=D:\xampp\php\php.exe

if not exist "%PHP_PATH%" (
    echo.
    echo [ERROR] PHP not found at common XAMPP locations.
    echo.
    echo Please make sure XAMPP is installed at one of these locations:
    echo   - C:\xampp
    echo   - C:\Program Files\xampp
    echo   - D:\xampp
    echo.
    echo Or edit this file and set the correct PHP path.
    echo.
    pause
    exit /b 1
)

echo [OK] PHP found at: %PHP_PATH%
echo [OK] Script path: %SCRIPT_PATH%
echo.

REM Delete existing task if it exists
echo Removing old task (if exists)...
schtasks /Delete /TN "OBO Auto Backup" /F 2>nul

echo.
echo Creating Windows Scheduled Task...
echo Task will run EVERY MINUTE to check for scheduled backups.
echo.

REM Create new task that runs every minute
REM /SC MINUTE = schedule type (minute)
REM /MO 1 = repeat every 1 minute
REM /RU SYSTEM = run as system account (works even when user is logged off)
REM /F = force (overwrite if exists)
REM /RL HIGHEST = run with highest privileges
schtasks /Create /TN "OBO Auto Backup" /TR "\"%PHP_PATH%\" \"%SCRIPT_PATH%\"" /SC MINUTE /MO 1 /RU SYSTEM /F /RL HIGHEST

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ========================================
    echo [SUCCESS] Setup Complete!
    echo ========================================
    echo.
    echo Your backups will now run AUTOMATICALLY!
    echo.
    echo HOW IT WORKS:
    echo - Windows Task runs every minute (in background)
    echo - Checks if current time matches your schedule time
    echo - If time matches -^> Runs backup automatically
    echo - Works even if you're not logged in or site is closed!
    echo.
    echo EXAMPLE:
    echo If you set a Daily schedule for 10:30 AM:
    echo - At 10:30 AM, backup runs automatically
    echo - No clicking needed!
    echo - No need to open the website!
    echo.
    echo TO VERIFY:
    echo 1. Open Task Scheduler (search "Task Scheduler" in Windows)
    echo 2. Look for "OBO Auto Backup" task
    echo 3. Check "Last Run Time" - should update every minute
    echo.
    echo TO TEST:
    echo 1. Create a schedule in the dashboard (e.g., Daily at current time)
    echo 2. Wait 1-2 minutes
    echo 3. Check dashboard - backup should run automatically!
    echo.
    echo ========================================
    echo.
) else (
    echo.
    echo ========================================
    echo [ERROR] Failed to create task!
    echo ========================================
    echo.
    echo Make sure you're running as Administrator:
    echo 1. Right-click this file
    echo 2. Select "Run as Administrator"
    echo 3. Try again
    echo.
)

pause

