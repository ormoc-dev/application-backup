USE `obo_systemad_db`;

-- Table to track backup operations
CREATE TABLE IF NOT EXISTS `backup_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `backup_type` VARCHAR(50) NOT NULL COMMENT 'Type of backup: full, incremental, table_name',
  `table_name` VARCHAR(100) NULL COMMENT 'Table that was backed up',
  `records_backed_up` INT UNSIGNED DEFAULT 0 COMMENT 'Number of records backed up',
  `backup_started_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `backup_completed_at` TIMESTAMP NULL,
  `status` ENUM('in_progress', 'completed', 'failed') NOT NULL DEFAULT 'in_progress',
  `error_message` TEXT NULL,
  `created_by` INT UNSIGNED NULL COMMENT 'User who initiated the backup',
  PRIMARY KEY (`id`),
  KEY `idx_backup_type` (`backup_type`),
  KEY `idx_table_name` (`table_name`),
  KEY `idx_status` (`status`),
  KEY `idx_backup_started_at` (`backup_started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Log of backup operations';

