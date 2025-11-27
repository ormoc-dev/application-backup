USE `obo_systemad_db`;

-- Main inspections backup table (mirrors OBO-LGU inspections table)
CREATE TABLE IF NOT EXISTS `inspections_backup` (
  `id` INT UNSIGNED NOT NULL,
  `transaction_no` VARCHAR(9) NULL COMMENT 'Transaction number: 5-digit sequence + year',
  `scanned_data` TEXT NOT NULL COMMENT 'QR code scanned data',
  `Owner/Firm/Applicant` VARCHAR(255) NULL COMMENT 'Owner/Firm/Applicant',
  `business_name` VARCHAR(255) NULL COMMENT 'Business name',
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Inspector who created the inspection',
  `latitude` DECIMAL(10, 8) NULL COMMENT 'Location latitude for Civil/Structural',
  `longitude` DECIMAL(11, 8) NULL COMMENT 'Location longitude for Civil/Structural',
  `inspection_start_time` DATETIME NULL COMMENT 'When inspection started',
  `inspection_end_time` DATETIME NULL COMMENT 'When inspection ended',
  `is_synced` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Whether data has been synced from mobile',
  `inspection_status` ENUM('evaluated_compliant', 'for_compliance') NULL COMMENT 'Inspection status',
  `recommendations` TEXT NULL COMMENT 'GS/RECOMMENDATIONS text',
  `original_created_at` TIMESTAMP NOT NULL COMMENT 'Original created_at from source',
  `original_updated_at` TIMESTAMP NULL COMMENT 'Original updated_at from source',
  `backed_up_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When this record was backed up',
  `last_synced_at` TIMESTAMP NULL COMMENT 'Last time this record was synced/updated from source',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_transaction_no` (`transaction_no`),
  KEY `idx_scanned_data` (`scanned_data`(255)),
  KEY `idx_is_synced` (`is_synced`),
  KEY `idx_original_created_at` (`original_created_at`),
  KEY `idx_backed_up_at` (`backed_up_at`),
  KEY `idx_last_synced_at` (`last_synced_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Backup of main inspections table from OBO-LGU';

