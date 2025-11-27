# application-backup - Backup Data Management System

A comprehensive backup system for OBO-LGU that provides data backup, synchronization, and management capabilities.

## 🎯 Purpose

application-backup serves as a **backup data management system** for OBO-LGU. It allows system administrators to:

- Backup all inspection data from OBO-LGU
- Perform incremental backups (only changed records)
- Monitor backup status and synchronization
- View backup logs and statistics
- Ensure data redundancy and disaster recovery

## 🏗️ System Architecture

### Database Structure

The system uses a separate database (`obo_systemad_db`) that mirrors the OBO-LGU database structure with backup-specific tables:

- All tables are suffixed with `_backup` (e.g., `inspections_backup`)
- Backup tables include additional tracking fields:
  - `original_created_at` - Original creation timestamp from source
  - `original_updated_at` - Original update timestamp from source
  - `backed_up_at` - When the record was first backed up
  - `last_synced_at` - Last time the record was synced/updated

### Backup Tables

1. **inspections_backup** - Main inspection records
2. **mechanical_inspections_backup** - Mechanical inspection data
3. **line_grade_inspections_backup** - Line & Grade inspection data
4. **architectural_inspections_backup** - Architectural inspection data
5. **civil_structural_inspections_backup** - Civil/Structural inspection data
6. **sanitary_plumbing_inspections_backup** - Sanitary/Plumbing inspection data
7. **electrical_electronics_inspections_backup** - Electrical/Electronics inspection data
8. **inspection_media_backup** - Inspection media files metadata
9. **inspection_permits_backup** - Permit information
10. **excel_imports_backup** - Excel import records
11. **excel_import_data_backup** - Excel import data
12. **transaction_sequences_backup** - Transaction sequence tracking
13. **backup_logs** - Backup operation logs

## 📋 Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache Web Server
- XAMPP (recommended for local development)
- OBO-LGU system must be running and accessible

## 🔧 Installation

### 1. Local Development Setup (XAMPP)

#### Auto-Start XAMPP Services on Windows

To automatically start Apache and MySQL when your PC boots:

**Method 1: Enable Windows Services (Recommended & Most Stable)**

This makes Apache and MySQL start automatically on boot even if XAMPP Control Panel is closed.

**Steps:**

1. Open XAMPP Control Panel
2. Click the red **X** under **Svc** for:
   - Apache
   - MySQL
   
   Example: `Apache | Svc [ ] → checked` and `MySQL | Svc [ ] → checked`

3. Windows will create services:
   - Apache2.4
   - MySQL

4. Open Services (Win + R → type `services.msc`)
5. Find and configure:
   - **Apache2.4** → Right-click → Properties → Startup type: **Automatic**
   - **MySQL** → Right-click → Properties → Startup type: **Automatic**

Now every time you turn on your PC:
- ✔ Apache starts automatically
- ✔ MySQL starts automatically

#### Setup MySQL User and Password

**Step 1: Configure phpMyAdmin**

Edit `C:\xampp\phpMyAdmin\config.inc.php` and update:

```php
$cfg['Servers'][$i]['auth_type'] = 'cookie';
$cfg['Servers'][$i]['user'] = 'OBO';
$cfg['Servers'][$i]['password'] = 'TWGCITYADMIN';
$cfg['Servers'][$i]['AllowNoPassword'] = false;
```

**Step 2: Create MySQL User (if needed)**

If you receive an error after changing the config, create the MySQL user manually:

1. Start MySQL service
2. Open Command Prompt (CMD)
3. Run:
   ```bash
   C:\xampp\mysql\bin\mysql.exe -u root
   ```

4. Inside MySQL, execute:
   ```sql
   CREATE USER 'OBO'@'localhost' IDENTIFIED BY 'TWGCITYADMIN';
   GRANT ALL PRIVILEGES ON *.* TO 'OBO'@'localhost' WITH GRANT OPTION;
   FLUSH PRIVILEGES;
   ```

5. Keep your `config.inc.php` settings as shown in Step 1

### 2. Database Setup

1. Create a MySQL database named `obo_systemad_db`:
   ```sql
   CREATE DATABASE obo_systemad_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Update database configuration in `config/env.php`:
   ```php
   return [
       'DB_HOST' => 'localhost',
       'DB_USERNAME' => 'root',
       'DB_PASSWORD' => '',
       'DB_NAME' => 'obo_systemad_db',
       
       // OBO-LGU Source Database Configuration
       'SOURCE_DB_HOST' => 'localhost',
       'SOURCE_DB_USERNAME' => 'root',
       'SOURCE_DB_PASSWORD' => '',
       'SOURCE_DB_NAME' => 'obo_db', // OBO-LGU database
   ];
   ```

### 3. Run Database Migrations

```bash
# Navigate to the project directory
cd /path/to/application-backup

# Run migrations via web browser
# Visit: http://localhost/application-backup/database/migrate.php

# Or via command line
php database/migrate.php
```

### 4. Access the Application

- Open your web browser
- Navigate to: `http://localhost/application-backup`
- Login with default credentials:
  - **Username:** `systemadmin`
  - **Password:** `admin123`

## 🔐 Default Users

After running migrations, the following default user is created:

| Username | Password | Role | Description |
|----------|----------|------|-------------|
| systemadmin | admin123 | systemadmin | System Administrator |

## 📊 Features

### 1. Full Backup
- Backs up all data from OBO-LGU to application-backup
- Handles all inspection-related tables
- Tracks backup operations in `backup_logs` table

### 2. Incremental Backup
- Only backs up records that have changed since last backup
- More efficient for regular synchronization
- Reduces backup time and database load

### 3. Backup Statistics
- View source vs backup record counts
- Check last sync time for each table
- Monitor synchronization status

### 4. Backup Logs
- Track all backup operations
- View backup history
- Monitor backup success/failure

## 🚀 API Endpoints

### Authentication
- `POST /api/auth/login.php` - User login
- `POST /api/auth/logout.php` - User logout
- `GET /api/auth/check_session.php` - Session validation

### Backup Operations
- `POST /api/controller/backup_all.php` - Backup all inspection data
- `POST /api/controller/backup_table.php` - Backup a specific table
- `POST /api/controller/incremental_backup.php` - Incremental backup
- `GET /api/controller/get_backup_stats.php` - Get backup statistics
- `GET /api/controller/get_backup_logs.php` - Get backup logs

## 📁 Project Structure

```
application-backup/
├── api/
│   ├── auth/                    # Authentication APIs
│   │   ├── login.php
│   │   ├── logout.php
│   │   ├── check_session.php
│   │   └── auth_helper.php
│   └── controller/              # Backup controller APIs
│       ├── backup_controller.php
│       ├── backup_all.php
│       ├── backup_table.php
│       ├── incremental_backup.php
│       ├── get_backup_stats.php
│       └── get_backup_logs.php
├── config/
│   ├── env.php                  # Environment configuration
│   └── database.php             # Database configuration
├── database/
│   ├── db.php                   # Database connection
│   ├── migrate.php              # Migration runner
│   └── migrations/              # SQL migration files
├── view/
│   ├── auth/
│   │   └── login.html           # Login page
│   └── dashboard.html           # Main dashboard
└── index.html                   # Welcome page
```

## 🔄 Backup Workflow

1. **Full Backup Process:**
   - Connects to OBO-LGU database (source)
   - Reads all records from each table
   - Inserts new records or updates existing ones in backup tables
   - Logs the backup operation

2. **Incremental Backup Process:**
   - Checks last sync time for each table
   - Queries only records updated/created since last backup
   - Updates or inserts records in backup tables
   - Updates last_synced_at timestamp

3. **Data Synchronization:**
   - Maintains original timestamps from source
   - Tracks backup and sync timestamps
   - Preserves data integrity

## 📝 Usage

### Performing a Full Backup

1. Login to the dashboard
2. Click "Backup All Data" button
3. Wait for the backup to complete
4. View statistics to verify backup

### Performing an Incremental Backup

1. Login to the dashboard
2. Click "Incremental Backup" button
3. System will sync only changed records
4. Check statistics for sync status

### Monitoring Backup Status

- Dashboard displays real-time statistics
- View backup status for each table
- Check last sync times
- Monitor synchronization status

## 🛡️ Security

- Session-based authentication
- Role-based access control
- SQL injection prevention with prepared statements
- Input sanitization
- Secure session management

## 🐛 Troubleshooting

### Database Connection Error
- Check database credentials in `config/env.php`
- Ensure MySQL service is running
- Verify both databases exist (source and backup)

### Source Database Unavailable
- System will log warnings but continue to function
- Backup operations will fail if source is unavailable
- Check source database connection settings

### Backup Failures
- Check backup logs for error messages
- Verify source database is accessible
- Ensure backup database has sufficient space
- Check file permissions

## 📞 Support

For technical support or questions:
- Check the troubleshooting section
- Review error logs
- Contact the development team

## 📄 License

This project is developed for Local Government Units and is intended for public service use.

---

**Note**: This system is designed specifically as a backup solution for OBO-LGU. Ensure regular backups are performed to maintain data redundancy and disaster recovery capabilities.
