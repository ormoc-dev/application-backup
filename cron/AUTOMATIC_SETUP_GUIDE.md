# 🚀 Automatic Backup Setup Guide

## ✅ What You Need to Know

**The "Run" button is ONLY for testing!** 

Once you set up automatic backups, they will run **automatically** at the scheduled time **without any clicking needed**.

## 🎯 Quick Setup (2 Minutes)

### Step 1: Run the Setup Script

1. Navigate to: `C:\xampp\htdocs\application-backup\cron\`
2. **Right-click** `ONE_CLICK_SETUP.bat`
3. Select **"Run as Administrator"**
4. Wait for "SUCCESS!" message
5. Done! ✅

### Step 2: Create a Schedule in Dashboard

1. Open the dashboard
2. Go to "Backup Schedules" section
3. Click "Create Schedule" or edit existing schedule
4. Set:
   - **Schedule Type**: Daily (or Weekly/Monthly)
   - **Backup Type**: Full or Incremental
   - **Time**: When you want backups to run (e.g., 02:00 AM)
   - **Active**: ✓ Checked
5. Click "Save"

## 🎉 That's It!

Your backups will now run **automatically** at the scheduled time!

## 📋 How It Works

1. **Windows Task Scheduler** runs a script every minute (in the background)
2. The script checks: "Is current time = schedule time?"
3. If **YES** → Runs backup automatically
4. If **NO** → Does nothing, waits for next minute

## ✨ Features

- ✅ **Fully Automatic** - No clicking needed
- ✅ **Works 24/7** - Even when you're not logged in
- ✅ **Works offline** - Doesn't need website to be open
- ✅ **Background process** - Runs silently
- ✅ **Versioning support** - Keeps multiple backup versions

## 🔍 Verify It's Working

### Method 1: Check Task Scheduler
1. Press `Windows Key + R`
2. Type: `taskschd.msc` and press Enter
3. Look for "OBO Auto Backup" task
4. Check "Last Run Time" - should update every minute

### Method 2: Check Dashboard
1. Create a test schedule for current time + 1 minute
2. Wait 1-2 minutes
3. Check "Last Run At" in the schedules table
4. Should show the backup ran automatically!

### Method 3: Check Backup Logs
1. Go to dashboard
2. Check backup statistics
3. "Last Synced" should update after automatic backup runs

## ⚙️ Advanced: Change Check Frequency

By default, the system checks every **1 minute**. 

To change it:
1. Open Task Scheduler
2. Find "OBO Auto Backup" task
3. Right-click → Properties → Triggers → Edit
4. Change "Repeat task every:" to your preferred interval
5. Click OK

**Note**: Checking every minute ensures backups run exactly at scheduled time.

## 🛠️ Troubleshooting

### Backups Not Running?

1. **Check Task Scheduler**:
   - Is "OBO Auto Backup" task enabled?
   - Is "Last Run Time" updating?

2. **Check Schedule**:
   - Is schedule "Active" (checked)?
   - Does schedule time match current time?

3. **Check PHP Path**:
   - Open Task Scheduler → "OBO Auto Backup" → Properties
   - Check "Actions" tab
   - Verify PHP path is correct: `C:\xampp\php\php.exe`

4. **Re-run Setup**:
   - Right-click `ONE_CLICK_SETUP.bat` → Run as Administrator
   - This will recreate the task

### Task Not Found?

Run the setup script again:
1. Right-click `ONE_CLICK_SETUP.bat`
2. Select "Run as Administrator"

## 📝 Important Notes

- The task runs as **SYSTEM** account, so it works even when you're logged off
- Backups run **automatically** - you don't need to open the website
- The "Run" button in dashboard is only for **manual testing**
- Once set up, backups will run **forever** until you disable the schedule

## 🎯 Example Schedule

**Daily Backup at 2:00 AM**
- Schedule Type: Daily
- Backup Type: Full
- Time: 02:00
- Active: ✓

**Result**: Every day at 2:00 AM, a full backup runs automatically!

**Weekly Backup on Monday at 3:00 AM**
- Schedule Type: Weekly
- Day of Week: Monday
- Backup Type: Incremental
- Time: 03:00
- Active: ✓

**Result**: Every Monday at 3:00 AM, an incremental backup runs automatically!


