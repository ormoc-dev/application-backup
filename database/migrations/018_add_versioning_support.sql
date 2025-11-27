USE `obo_systemad_db`;

-- Add versioning support to backup_logs table
ALTER TABLE `backup_logs` 
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Unique identifier for this backup version' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD COLUMN `parent_version_id` INT UNSIGNED NULL COMMENT 'Parent version ID if this is an incremental version' AFTER `version_number`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`),
ADD INDEX `idx_parent_version_id` (`parent_version_id`);

-- Add versioning support to backup_schedules table
ALTER TABLE `backup_schedules`
ADD COLUMN `max_versions` INT UNSIGNED NOT NULL DEFAULT 5 COMMENT 'Maximum number of backup versions to keep' AFTER `backup_type`,
ADD COLUMN `auto_cleanup` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Whether to automatically clean up old versions' AFTER `max_versions`;

-- Update existing schedules to have default version settings
UPDATE `backup_schedules` SET `max_versions` = 5, `auto_cleanup` = 1 WHERE `max_versions` IS NULL;

-- Create a function to generate unique backup version IDs
-- We'll use a timestamp-based approach in PHP, but this table helps track them
CREATE TABLE IF NOT EXISTS `backup_versions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `backup_version_id` INT UNSIGNED NOT NULL COMMENT 'Unique version identifier',
  `table_name` VARCHAR(100) NOT NULL COMMENT 'Table that was backed up',
  `backup_type` ENUM('full', 'incremental') NOT NULL DEFAULT 'full',
  `version_number` INT UNSIGNED NOT NULL COMMENT 'Sequential version number',
  `parent_version_id` INT UNSIGNED NULL COMMENT 'Parent version if incremental',
  `records_count` INT UNSIGNED DEFAULT 0 COMMENT 'Number of records in this version',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Whether this version is still active (not deleted)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_backup_version_id` (`backup_version_id`),
  KEY `idx_table_name` (`table_name`),
  KEY `idx_version_number` (`version_number`),
  KEY `idx_parent_version_id` (`parent_version_id`),
  KEY `idx_is_active` (`is_active`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Tracks backup versions for versioning system';

