# Quick Setup Guide - Automatic Backups

## 🎯 Goal
Set up automatic backups so schedules run at their scheduled times **without clicking "Run Now"**.

## ⚡ Quick Setup (Windows)

### Method 1: Automatic (Easiest)

1. **Right-click** `setup_windows_task.bat`
2. Select **"Run as Administrator"**
3. Done! ✅

The task will run every hour and automatically execute any scheduled backups.

### Method 2: Manual Setup (5 minutes)

1. Press **Windows Key + R**
2. Type: `taskschd.msc` and press Enter
3. Click **"Create Basic Task"** (right side)
4. Fill in:
   - **Name**: `application-backup Backup`
   - **Description**: `Automatic backup scheduler`
5. Click **Next**
6. **Trigger**: Select **"Daily"**
7. Click **Next**
8. **Start date**: Today
9. **Recur every**: `1` days
10. Click **Next**
11. **Action**: Select **"Start a program"**
12. Click **Next**
13. **Program/script**: `C:\xampp\php\php.exe`
    - (Adjust if XAMPP is in different location)
14. **Add arguments**: `C:\xampp\htdocs\application-backup\api\controller\run_scheduled_backups.php`
    - (Adjust path if needed)
15. **Start in**: `C:\xampp\htdocs\application-backup`
16. Click **Next**, then **Finish**
17. **IMPORTANT**: Right-click the task → **Properties**
18. Go to **Triggers** tab → Click **Edit**
19. Check **"Repeat task every:"** → Set to **"1 hour(s)"**
20. Set **"for a duration of:"** to **"Indefinitely"**
21. Click **OK**
22. Go to **General** tab
    - Check **"Run whether user is logged on or not"**
    - Check **"Run with highest privileges"**
23. Go to **Settings** tab
    - Check **"Run task as soon as possible after a scheduled start is missed"**
24. Click **OK**

✅ **Done!** The system will now automatically check every hour and run scheduled backups.

## 🧪 Testing

1. **Test the script manually:**
   - Double-click `run_backups.bat`
   - Or visit: `http://localhost/application-backup/api/controller/run_scheduled_backups.php`

2. **Test the scheduled task:**
   - In Task Scheduler, right-click "application-backup Backup"
   - Select **"Run"**
   - Check if backups execute

3. **Verify it's working:**
   - Wait for your scheduled time
   - Check the dashboard - "Last Run" should update automatically
   - No need to click "Run Now"!

## 📋 How It Works

1. **Windows Task Scheduler** runs `run_scheduled_backups.php` every hour
2. The script checks all active schedules
3. If a schedule's time has arrived, it runs the backup automatically
4. The schedule's "Last Run" time is updated
5. Next run time is calculated automatically

## ⏰ Schedule Times

- All times are in **Philippines Time (Asia/Manila)**
- The system checks every hour for due schedules
- If your schedule is set for 10:07 AM, it will run between 10:00-11:00 AM

## 🔧 Troubleshooting

**Schedule not running?**
- Check if Task Scheduler is running: Open Task Scheduler and verify the task exists
- Check task history: Right-click task → "History" tab
- Test manually: Run `run_backups.bat` to see if there are errors
- Check PHP path: Make sure `C:\xampp\php\php.exe` exists

**Schedule shows "Never" for Last Run?**
- Click "Recalculate Times" button in dashboard
- Or click "Run Now" to test manually

**Need to change schedule time?**
- Edit the schedule in the dashboard
- The next run time will be recalculated automatically

