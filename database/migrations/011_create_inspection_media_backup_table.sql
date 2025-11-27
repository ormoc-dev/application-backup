USE `obo_systemad_db`;

-- Inspection media backup table
CREATE TABLE IF NOT EXISTS `inspection_media_backup` (
  `id` INT UNSIGNED NOT NULL,
  `inspection_id` INT UNSIGNED NOT NULL COMMENT 'Reference to main inspection',
  `section` VARCHAR(50) NOT NULL COMMENT 'Section name (Mechanical, Line and Grade, etc.)',
  `media_type` ENUM('image', 'video') NOT NULL COMMENT 'Type of media',
  `media_path` VARCHAR(500) NOT NULL COMMENT 'Path to media file',
  `file_name` VARCHAR(255) NULL COMMENT 'Original file name',
  `file_size` INT UNSIGNED NULL COMMENT 'File size in bytes',
  `mime_type` VARCHAR(100) NULL COMMENT 'MIME type of file',
  `original_created_at` TIMESTAMP NOT NULL COMMENT 'Original created_at from source',
  `backed_up_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When this record was backed up',
  `last_synced_at` TIMESTAMP NULL COMMENT 'Last time this record was synced/updated from source',
  PRIMARY KEY (`id`),
  KEY `idx_inspection_id` (`inspection_id`),
  KEY `idx_section` (`section`),
  KEY `idx_media_type` (`media_type`),
  KEY `idx_backed_up_at` (`backed_up_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Backup of inspection media files from OBO-LGU';

