<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Backup Setup</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
            background: #FFFFFF;
        }
        .test-section {
            background: #F5F5F5;
            padding: 20px;
            margin: 20px 0;
            border-radius: 4px;
            border: 1px solid #E0E0E0;
        }
        .success { color: #2E7D32; }
        .error { color: #C62828; }
        .info { color: #1976D2; }
        button {
            background: #87CEEB;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 4px;
            cursor: pointer;
            margin: 10px 5px;
        }
        button:hover { background: #6BB6D6; }
        pre {
            background: #F5F5F5;
            padding: 15px;
            border-radius: 4px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <h1>application-backup Backup Setup Test</h1>
    
    <div class="test-section">
        <h2>1. Test Backup Script</h2>
        <p>Click to test if the backup script works:</p>
        <button onclick="testBackup()">Test Backup Script</button>
        <div id="backupResult"></div>
    </div>
    
    <div class="test-section">
        <h2>2. Check Scheduled Task (Windows)</h2>
        <p>To check if Windows Task Scheduler is set up:</p>
        <ol>
            <li>Open <strong>Task Scheduler</strong> (search in Windows)</li>
            <li>Look for task named: <strong>"application-backup Backup"</strong></li>
            <li>Check if it's enabled and set to run every hour</li>
        </ol>
        <p class="info">💡 See <code>cron/QUICK_SETUP.md</code> for setup instructions</p>
    </div>
    
    <div class="test-section">
        <h2>3. Manual Test Command</h2>
        <p>Run this command in Command Prompt to test:</p>
        <pre>cd C:\xampp\htdocs\application-backup
C:\xampp\php\php.exe api\controller\run_scheduled_backups.php</pre>
    </div>
    
    <div class="test-section">
        <h2>4. Current Status</h2>
        <p><strong>Current Time (Philippines):</strong> <span id="currentTime"></span></p>
        <p><strong>Timezone:</strong> <span id="timezone"></span></p>
    </div>

    <script>
        function updateTime() {
            const now = new Date();
            const phTime = new Date(now.toLocaleString("en-US", {timeZone: "Asia/Manila"}));
            document.getElementById('currentTime').textContent = phTime.toLocaleString('en-US', {
                timeZone: 'Asia/Manila',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            });
            document.getElementById('timezone').textContent = Intl.DateTimeFormat().resolvedOptions().timeZone;
        }
        
        async function testBackup() {
            const resultDiv = document.getElementById('backupResult');
            resultDiv.innerHTML = '<p class="info">Testing...</p>';
            
            try {
                const response = await fetch('/application-backup/api/controller/run_scheduled_backups.php');
                const data = await response.json();
                
                if (data.success) {
                    resultDiv.innerHTML = `
                        <p class="success">✅ Script works! Executed ${data.executed} backup(s).</p>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    `;
                } else {
                    resultDiv.innerHTML = `<p class="error">❌ Error: ${data.message}</p>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<p class="error">❌ Error: ${error.message}</p>`;
            }
        }
        
        updateTime();
        setInterval(updateTime, 1000);
    </script>
</body>
</html>

