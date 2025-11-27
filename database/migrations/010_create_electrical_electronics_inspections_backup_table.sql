USE `obo_systemad_db`;

-- Electrical/Electronics inspections backup table
CREATE TABLE IF NOT EXISTS `electrical_electronics_inspections_backup` (
  `id` INT UNSIGNED NOT NULL,
  `inspection_id` INT UNSIGNED NOT NULL COMMENT 'Reference to main inspection',
  `remarks` TEXT NULL COMMENT 'Inspection remarks',
  `assessment` TEXT NULL COMMENT 'Inspection assessment',
  `deduction` DECIMAL(10,2) NULL DEFAULT NULL COMMENT 'Deduction amount for this section',
  `status` ENUM('not_passed', 'in_progress', 'passed') NOT NULL DEFAULT 'not_passed',
  `original_created_at` TIMESTAMP NOT NULL COMMENT 'Original created_at from source',
  `original_updated_at` TIMESTAMP NULL COMMENT 'Original updated_at from source',
  `backed_up_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When this record was backed up',
  `last_synced_at` TIMESTAMP NULL COMMENT 'Last time this record was synced/updated from source',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_inspection_id` (`inspection_id`),
  KEY `idx_status` (`status`),
  KEY `idx_backed_up_at` (`backed_up_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Backup of Electrical/Electronics inspection section data from OBO-LGU';

