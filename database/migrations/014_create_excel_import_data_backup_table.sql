USE `obo_systemad_db`;

-- Excel import data backup table
CREATE TABLE IF NOT EXISTS `excel_import_data_backup` (
  `id` INT NOT NULL,
  `import_id` INT NOT NULL,
  `row_number` INT NOT NULL,
  `column_name` VARCHAR(100) NOT NULL,
  `column_value` TEXT NULL,
  `original_created_at` TIMESTAMP NOT NULL COMMENT 'Original created_at from source',
  `backed_up_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When this record was backed up',
  `last_synced_at` TIMESTAMP NULL COMMENT 'Last time this record was synced/updated from source',
  PRIMARY KEY (`id`),
  KEY `idx_import_row` (`import_id`, `row_number`),
  KEY `idx_import_column` (`import_id`, `column_name`),
  KEY `idx_backed_up_at` (`backed_up_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Backup of excel import data from OBO-LGU';

