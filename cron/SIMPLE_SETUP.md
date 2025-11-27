# Simple Automatic Backup Setup

## ✅ EASIEST METHOD - Just 2 Steps!

### Step 1: Create a Simple Scheduled Task

1. Press **Windows Key + R**
2. Type: `taskschd.msc` and press Enter
3. Click **"Create Basic Task"**
4. Name: `OBO Auto Backup`
5. Trigger: **Daily**
6. Time: **00:00** (doesn't matter, we'll change it)
7. Action: **Start a program**
8. Program: `C:\xampp\php\php.exe`
9. Arguments: `C:\xampp\htdocs\application-backup\api\controller\auto_check_schedules.php`
10. Start in: `C:\xampp\htdocs\application-backup`
11. Click **Finish**

### Step 2: Make it Run Every Minute

1. Right-click the task → **Properties**
2. Go to **Triggers** tab → Click **Edit**
3. Check **"Repeat task every:"**
4. Set to **"1 minute(s)"**
5. Set **"for a duration of:"** to **"Indefinitely"**
6. Click **OK** → Click **OK**

## 🎉 DONE!

Now the system will:
- Check every minute if any schedule time matches current time
- If time matches → automatically run the backup
- No clicking needed!

## How It Works

1. Task runs `auto_check_schedules.php` every minute
2. Script checks: Is current time = schedule time?
3. If YES → Run backup automatically
4. If NO → Do nothing, wait for next minute

## Your Schedule

- **Time**: 10:30:00 AM
- **Type**: Daily

At 10:30 AM, the script will detect the time matches and run your backup automatically!

## Test It

Wait until 10:30 AM and watch the dashboard - the backup should run automatically and "Last Run" will update!

