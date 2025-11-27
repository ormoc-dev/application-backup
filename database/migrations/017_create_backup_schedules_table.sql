USE `obo_systemad_db`;

-- Backup schedules configuration table
CREATE TABLE IF NOT EXISTS `backup_schedules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `schedule_name` VARCHAR(100) NOT NULL COMMENT 'Name for this schedule',
  `schedule_type` ENUM('daily', 'weekly', 'monthly') NOT NULL COMMENT 'Type of schedule',
  `backup_type` ENUM('full', 'incremental') NOT NULL DEFAULT 'incremental' COMMENT 'Type of backup to perform',
  `time_of_day` TIME NOT NULL DEFAULT '02:00:00' COMMENT 'Time to run backup (HH:MM:SS)',
  `day_of_week` TINYINT NULL COMMENT 'Day of week (0=Sunday, 1=Monday, etc.) for weekly schedules',
  `day_of_month` TINYINT NULL COMMENT 'Day of month (1-31) for monthly schedules',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Whether this schedule is active',
  `last_run_at` TIMESTAMP NULL COMMENT 'Last time this schedule was executed',
  `next_run_at` TIMESTAMP NULL COMMENT 'Next scheduled run time',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_is_active` (`is_active`),
  KEY `idx_next_run_at` (`next_run_at`),
  KEY `idx_schedule_type` (`schedule_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Backup schedule configurations';

-- Insert default schedules
INSERT INTO `backup_schedules` (`schedule_name`, `schedule_type`, `backup_type`, `time_of_day`, `is_active`) VALUES
('Daily Incremental Backup', 'daily', 'incremental', '02:00:00', 0),
('Weekly Full Backup', 'weekly', 'full', '03:00:00', 0),
('Monthly Full Backup', 'monthly', 'full', '04:00:00', 0);

