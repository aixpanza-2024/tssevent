-- TransNational Global - registration database
-- Import in phpMyAdmin (Import tab) or run:  mysql -u root -p your_database < database.sql
-- Structure only, no customer data. The site also creates this table
-- automatically on first use (DataAccess::ensureTable), so importing is optional.

CREATE TABLE IF NOT EXISTS tn_registrations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    -- Step 1 (required: name, whatsapp, programme)
    name VARCHAR(120) NOT NULL,
    country_code VARCHAR(6) NOT NULL DEFAULT '+91',
    whatsapp VARCHAR(15) NOT NULL,
    age TINYINT UNSIGNED NULL,
    qualification VARCHAR(60) NULL,
    programme VARCHAR(60) NOT NULL,
    programme_other VARCHAR(120) NULL,
    intake VARCHAR(40) NULL,
    district VARCHAR(60) NULL,
    german_level VARCHAR(40) NULL,
    -- Step 2 (optional details)
    email VARCHAR(160) NULL,
    passing_year SMALLINT UNSIGNED NULL,
    preferred_field VARCHAR(80) NULL,
    experience_or_score VARCHAR(20) NULL,
    destination VARCHAR(60) NULL,
    timeline VARCHAR(40) NULL,
    consent TINYINT(1) NOT NULL DEFAULT 0,
    -- Admin lead tracking
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    remark TEXT NULL,
    status_updated_at DATETIME NULL,
    details_added_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_phone (country_code, whatsapp),
    KEY idx_programme (programme),
    KEY idx_status (status),
    KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
