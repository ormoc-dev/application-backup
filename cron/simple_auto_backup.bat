@echo off
REM Simple auto-backup script - Run this every minute
REM This checks if any schedule time matches current time and runs it automatically

cd /d C:\xampp\htdocs\application-backup
C:\xampp\php\php.exe api\controller\auto_check_schedules.php

