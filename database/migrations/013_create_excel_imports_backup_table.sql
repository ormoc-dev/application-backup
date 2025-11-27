USE `obo_systemad_db`;

-- Excel imports backup table
CREATE TABLE IF NOT EXISTS `excel_imports_backup` (
  `id` INT NOT NULL,
  `filename` VARCHAR(255) NOT NULL,
  `original_filename` VARCHAR(255) NOT NULL,
  `file_size` INT NOT NULL,
  `total_rows` INT DEFAULT 0,
  `processed_rows` INT DEFAULT 0,
  `status` ENUM('uploaded', 'processing', 'completed', 'failed') DEFAULT 'uploaded',
  `error_message` TEXT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `original_created_at` TIMESTAMP NOT NULL COMMENT 'Original created_at from source',
  `original_updated_at` TIMESTAMP NULL COMMENT 'Original updated_at from source',
  `backed_up_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When this record was backed up',
  `last_synced_at` TIMESTAMP NULL COMMENT 'Last time this record was synced/updated from source',
  PRIMARY KEY (`id`),
  KEY `idx_backed_up_at` (`backed_up_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Backup of excel imports from OBO-LGU';

