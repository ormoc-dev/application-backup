@echo off
REM Windows batch file to run scheduled backups
REM This file is called by Windows Task Scheduler every hour

REM Change to the application-backup directory
cd /d C:\xampp\htdocs\application-backup

REM Run the scheduled backups script
C:\xampp\php\php.exe api\controller\run_scheduled_backups.php

REM Log the execution (optional)
REM echo %date% %time% - Backup check completed >> cron\backup.log

