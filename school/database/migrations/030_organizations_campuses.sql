-- ============================================================
-- Migration 030: Organizations & Campuses
-- Adds multi-tenant hierarchy: Organization → Campus → Section
-- ============================================================

-- Organizations (top-level tenant)
CREATE TABLE IF NOT EXISTS organizations (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150) NOT NULL,
    slug       VARCHAR(50) NOT NULL UNIQUE,
    logo       VARCHAR(255) DEFAULT NULL,
    address    TEXT,
    phone      VARCHAR(30) DEFAULT NULL,
    email      VARCHAR(150) DEFAULT NULL,
    website    VARCHAR(255) DEFAULT NULL,
    settings   JSON DEFAULT NULL,
    is_active  TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default organization
INSERT IGNORE INTO organizations (id, name, slug) VALUES (1, 'Default Organization', 'default');

-- Campuses (physical locations within an organization)
CREATE TABLE IF NOT EXISTS campuses (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id INT UNSIGNED NOT NULL,
    name            VARCHAR(150) NOT NULL,
    address         TEXT,
    phone           VARCHAR(30) DEFAULT NULL,
    is_active       TINYINT(1) DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default campus
INSERT IGNORE INTO campuses (id, organization_id, name) VALUES (1, 1, 'Main Campus');

-- Add organization_id and campus_id to sections (idempotent)
SET @dbname = DATABASE();
SET @has_org = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'sections' AND COLUMN_NAME = 'organization_id');

SET @sql = IF(@has_org = 0,
    'ALTER TABLE sections
        ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
        ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
        ADD INDEX idx_sections_org (organization_id),
        ADD INDEX idx_sections_campus (campus_id)',
    'DO 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE sections SET organization_id = 1 WHERE organization_id IS NULL;
UPDATE sections SET campus_id = 1 WHERE campus_id IS NULL;

-- Now make organization_id NOT NULL (only if it was just added)
SET @sql = IF(@has_org = 0,
    'ALTER TABLE sections MODIFY COLUMN organization_id INT UNSIGNED NOT NULL',
    'DO 1');
PREPARE stmt2 FROM @sql;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;
