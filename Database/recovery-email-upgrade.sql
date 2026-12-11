-- Existing databases only; new installations get these fields from schema.sql.
SET @has_recovery_email = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'utilisateur'
      AND COLUMN_NAME = 'email_recuperation'
);
SET @recovery_email_ddl = IF(
    @has_recovery_email = 0,
    'ALTER TABLE utilisateur ADD COLUMN email_recuperation VARCHAR(150) NULL',
    'SELECT 1'
);
PREPARE add_recovery_email FROM @recovery_email_ddl;
EXECUTE add_recovery_email;
DEALLOCATE PREPARE add_recovery_email;

SET @has_recovery_verified = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'utilisateur'
      AND COLUMN_NAME = 'email_recuperation_verified_at'
);
SET @recovery_verified_ddl = IF(
    @has_recovery_verified = 0,
    'ALTER TABLE utilisateur ADD COLUMN email_recuperation_verified_at DATETIME NULL',
    'SELECT 1'
);
PREPARE add_recovery_verified FROM @recovery_verified_ddl;
EXECUTE add_recovery_verified;
DEALLOCATE PREPARE add_recovery_verified;

SET @has_recovery_email_index = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'utilisateur'
      AND INDEX_NAME = 'uq_utilisateur_email_recuperation'
);
SET @recovery_email_index_ddl = IF(
    @has_recovery_email_index = 0,
    'CREATE UNIQUE INDEX uq_utilisateur_email_recuperation ON utilisateur (email_recuperation)',
    'SELECT 1'
);
PREPARE add_recovery_email_index FROM @recovery_email_index_ddl;
EXECUTE add_recovery_email_index;
DEALLOCATE PREPARE add_recovery_email_index;

CREATE TABLE IF NOT EXISTS email_recovery_verification (
    utilisateur_id INT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;
