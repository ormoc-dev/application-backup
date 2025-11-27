USE `obo_systemad_db`;

-- Add versioning columns to all backup tables
-- This allows each record to track which backup version it belongs to

-- Inspections backup
ALTER TABLE `inspections_backup`
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Backup version this record belongs to' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NULL COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`);

-- Mechanical inspections backup
ALTER TABLE `mechanical_inspections_backup`
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Backup version this record belongs to' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NULL COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`);

-- Line grade inspections backup
ALTER TABLE `line_grade_inspections_backup`
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Backup version this record belongs to' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NULL COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`);

-- Architectural inspections backup
ALTER TABLE `architectural_inspections_backup`
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Backup version this record belongs to' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NULL COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`);

-- Civil structural inspections backup
ALTER TABLE `civil_structural_inspections_backup`
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Backup version this record belongs to' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NULL COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`);

-- Sanitary plumbing inspections backup
ALTER TABLE `sanitary_plumbing_inspections_backup`
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Backup version this record belongs to' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NULL COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`);

-- Electrical electronics inspections backup
ALTER TABLE `electrical_electronics_inspections_backup`
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Backup version this record belongs to' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NULL COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`);

-- Inspection permits backup
ALTER TABLE `inspection_permits_backup`
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Backup version this record belongs to' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NULL COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`);

-- Inspection media backup
ALTER TABLE `inspection_media_backup`
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Backup version this record belongs to' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NULL COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`);

-- Excel imports backup
ALTER TABLE `excel_imports_backup`
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Backup version this record belongs to' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NULL COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`);

-- Excel import data backup
ALTER TABLE `excel_import_data_backup`
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Backup version this record belongs to' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NULL COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`);

-- Transaction sequences backup
ALTER TABLE `transaction_sequences_backup`
ADD COLUMN `backup_version_id` INT UNSIGNED NULL COMMENT 'Backup version this record belongs to' AFTER `id`,
ADD COLUMN `version_number` INT UNSIGNED NULL COMMENT 'Version number for this backup' AFTER `backup_version_id`,
ADD INDEX `idx_backup_version_id` (`backup_version_id`),
ADD INDEX `idx_version_number` (`version_number`);


