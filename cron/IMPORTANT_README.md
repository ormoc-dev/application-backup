# ⚠️ IMPORTANT: Automatic Backups Setup

## Why Backups Don't Run When Dashboard is Closed

**The JavaScript auto-checker only works when the dashboard is open in your browser.**

When you close the browser:
- ❌ JavaScript stops running
- ❌ Auto-backup checker stops
- ❌ Schedules won't run automatically

## ✅ Solution: Windows Task Scheduler

You MUST set up Windows Task Scheduler to run backups automatically, even when:
- Dashboard is closed
- Browser is closed
- Computer is locked
- User is logged off

## 🚀 Quick Setup (ONE CLICK)

1. **Right-click** `ONE_CLICK_SETUP.bat`
2. Select **"Run as Administrator"**
3. Wait for confirmation
4. **DONE!** ✅

The task will now run every minute and check for scheduled backups.

## 🔍 Check if Setup is Working

1. **Right-click** `check_scheduler_status.bat`
2. Select **"Run"**
3. It will show if the task is configured

## 📋 Manual Setup (If One-Click Doesn't Work)

See `SIMPLE_SETUP.md` for detailed step-by-step instructions.

## ⚙️ How It Works

1. **Windows Task Scheduler** runs `auto_check_schedules.php` every minute
2. Script checks: Is current time = schedule time?
3. If YES → Runs backup automatically
4. Works 24/7, even when dashboard is closed

## 🧪 Test It

1. Set up a schedule for 2 minutes from now
2. Close the dashboard
3. Wait 2 minutes
4. Check the database - backup should have run!

## 📝 Notes

- Task runs as SYSTEM account (works when logged off)
- Runs every minute (checks for due schedules)
- No need to keep dashboard open
- Fully automatic once set up

---

**Remember:** The dashboard JavaScript is just for convenience. The real automatic backups happen via Windows Task Scheduler!

