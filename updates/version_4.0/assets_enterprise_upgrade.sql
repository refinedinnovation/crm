-- Enterprise Assets Enhancements
-- Safe to run multiple times.

SET @db_name := DATABASE();

SET @sql := IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = @db_name AND table_name = 'rise_superops_assets' AND column_name = 'source_type'
    ),
    'SELECT 1',
    'ALTER TABLE rise_superops_assets ADD COLUMN source_type varchar(20) NOT NULL DEFAULT ''superops'' AFTER client_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = @db_name AND table_name = 'rise_superops_assets' AND column_name = 'requester_id'
    ),
    'SELECT 1',
    'ALTER TABLE rise_superops_assets ADD COLUMN requester_id int NOT NULL DEFAULT 0 AFTER portal_url'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = @db_name AND table_name = 'rise_superops_assets' AND column_name = 'ticket_id'
    ),
    'SELECT 1',
    'ALTER TABLE rise_superops_assets ADD COLUMN ticket_id int NOT NULL DEFAULT 0 AFTER requester_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = @db_name AND table_name = 'rise_superops_assets' AND column_name = 'notes'
    ),
    'SELECT 1',
    'ALTER TABLE rise_superops_assets ADD COLUMN notes text NULL AFTER ticket_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = @db_name AND table_name = 'rise_superops_assets' AND index_name = 'idx_superops_assets_source_type'
    ),
    'SELECT 1',
    'ALTER TABLE rise_superops_assets ADD INDEX idx_superops_assets_source_type (source_type)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = @db_name AND table_name = 'rise_superops_assets' AND index_name = 'idx_superops_assets_requester_id'
    ),
    'SELECT 1',
    'ALTER TABLE rise_superops_assets ADD INDEX idx_superops_assets_requester_id (requester_id)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = @db_name AND table_name = 'rise_superops_assets' AND index_name = 'idx_superops_assets_ticket_id'
    ),
    'SELECT 1',
    'ALTER TABLE rise_superops_assets ADD INDEX idx_superops_assets_ticket_id (ticket_id)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = @db_name AND table_name = 'rise_tickets' AND column_name = 'asset_id'
    ),
    'SELECT 1',
    'ALTER TABLE rise_tickets ADD COLUMN asset_id int NOT NULL DEFAULT 0 AFTER task_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = @db_name AND table_name = 'rise_tickets' AND index_name = 'idx_tickets_asset_id'
    ),
    'SELECT 1',
    'ALTER TABLE rise_tickets ADD INDEX idx_tickets_asset_id (asset_id)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
