# Automatic Backup Scheduling

## ⚠️ IMPORTANT: Setup Required for Automatic Execution

**The schedules will NOT run automatically until you set up a cron job or Windows Task Scheduler.**

The "Run Now" button is only for manual testing. For automatic execution, follow the setup below.

## Setup Instructions

### Windows (Task Scheduler) - EASIEST METHOD

**Option 1: Automatic Setup (Recommended)**
1. Right-click `setup_windows_task.bat` and select "Run as Administrator"
2. The script will create the scheduled task automatically
3. Done! Backups will run automatically every hour

**Option 2: Manual Setup**
1. Open **Task Scheduler** (search in Windows Start menu)
2. Click **Create Basic Task** (right side)
3. Name: "application-backup Backup"
4. Trigger: **Daily**, Start: Today, Recur every: 1 days
5. Action: **Start a program**
6. Program: `C:\xampp\php\php.exe`
7. Arguments: `C:\xampp\htdocs\application-backup\api\controller\run_scheduled_backups.php`
8. Start in: `C:\xampp\htdocs\application-backup`
9. Click Finish
10. **IMPORTANT**: Right-click the task → Properties → Triggers → Edit
    - Check "Repeat task every: 1 hour(s)"
    - Set "for a duration of:" to "Indefinitely"
    - Click OK
11. General tab: Check "Run whether user is logged on or not"
12. Settings tab: Check "Run task as soon as possible after a scheduled start is missed"

**See `setup_windows_task_manual.txt` for detailed step-by-step instructions.**

### Linux/Unix (Crontab)

1. Edit crontab: `crontab -e`
2. Add this line to run every hour:
   ```
   0 * * * * cd /path/to/application-backup && php api/controller/run_scheduled_backups.php
   ```
3. Or run every 15 minutes:
   ```
   */15 * * * * cd /path/to/application-backup && php api/controller/run_scheduled_backups.php
   ```

**Or use the shell script:**
1. Make it executable: `chmod +x run_backups.sh`
2. Edit the script to set correct paths
3. Add to crontab: `0 * * * * /path/to/run_backups.sh`

## How It Works

1. The cron/scheduler runs `run_scheduled_backups.php` periodically (recommended: every hour)
2. The script checks for schedules that are due to run
3. It executes the backup (full or incremental) based on schedule configuration
4. It updates the schedule's `last_run_at` and calculates `next_run_at`

## Schedule Configuration

Configure schedules in the dashboard:
- **Daily**: Runs every day at specified time
- **Weekly**: Runs on specific day of week at specified time
- **Monthly**: Runs on specific day of month at specified time

## Testing

You can manually trigger scheduled backups by visiting:
`http://localhost/application-backup/api/controller/run_scheduled_backups.php`

This will run any schedules that are due.

