USE `obo_systemad_db`;

-- Inspection permits backup table
CREATE TABLE IF NOT EXISTS `inspection_permits_backup` (
  `id` INT UNSIGNED NOT NULL,
  `inspection_id` INT UNSIGNED NOT NULL,
  `has_building_permit` TINYINT(1) NULL,
  `building_permit_recommendation` TEXT NULL,
  `building_permit_id` VARCHAR(255) NULL COMMENT 'Business Permit ID when has_building_permit is YES',
  `has_occupancy_permit` TINYINT(1) NULL,
  `occupancy_permit_issued_year` INT NULL,
  `occupancy_permit_recommendation` TEXT NULL,
  `occupancy_permit_id` VARCHAR(255) NULL COMMENT 'Occupancy Permit ID when has_occupancy_permit is YES',
  `original_created_at` TIMESTAMP NOT NULL COMMENT 'Original created_at from source',
  `original_updated_at` TIMESTAMP NULL COMMENT 'Original updated_at from source',
  `backed_up_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When this record was backed up',
  `last_synced_at` TIMESTAMP NULL COMMENT 'Last time this record was synced/updated from source',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_inspection_permit` (`inspection_id`),
  KEY `idx_backed_up_at` (`backed_up_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Backup of permit requirements from OBO-LGU';

