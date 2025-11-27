@echo off
REM Check if Windows Task Scheduler is set up correctly

echo ========================================
echo Checking OBO-SYSTEMAD Scheduler Status
echo ========================================
echo.

REM Check if task exists
schtasks /Query /TN "OBO Auto Backup" >nul 2>&1

if %ERRORLEVEL% EQU 0 (
    echo [OK] Task "OBO Auto Backup" exists
    echo.
    echo Task Details:
    schtasks /Query /TN "OBO Auto Backup" /FO LIST /V
    echo.
    echo ========================================
    echo Task is configured!
    echo ========================================
    echo.
    echo The backup system will run automatically even when dashboard is closed.
    echo.
) else (
    echo [ERROR] Task "OBO Auto Backup" NOT FOUND
    echo.
    echo ========================================
    echo SETUP REQUIRED
    echo ========================================
    echo.
    echo To enable automatic backups when dashboard is closed:
    echo.
    echo 1. Right-click: ONE_CLICK_SETUP.bat
    echo 2. Select: "Run as Administrator"
    echo 3. Wait for confirmation
    echo.
    echo OR manually set up Windows Task Scheduler:
    echo - See SIMPLE_SETUP.md for instructions
    echo.
)

pause

