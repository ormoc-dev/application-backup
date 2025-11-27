USE `obo_systemad_db`;

-- Transaction sequences backup table
CREATE TABLE IF NOT EXISTS `transaction_sequences_backup` (
  `id` INT UNSIGNED NOT NULL,
  `year` INT UNSIGNED NOT NULL COMMENT 'Year for the sequence (e.g., 2025)',
  `last_sequence` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Last sequence number used for this year',
  `original_created_at` TIMESTAMP NOT NULL COMMENT 'Original created_at from source',
  `original_updated_at` TIMESTAMP NULL COMMENT 'Original updated_at from source',
  `backed_up_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When this record was backed up',
  `last_synced_at` TIMESTAMP NULL COMMENT 'Last time this record was synced/updated from source',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_year` (`year`),
  KEY `idx_year` (`year`),
  KEY `idx_backed_up_at` (`backed_up_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Backup of transaction sequences from OBO-LGU';

