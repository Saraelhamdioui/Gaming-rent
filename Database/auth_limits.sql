-- Migration additive : aucune suppression de compte ni de donnée.
USE gamingrent;
CREATE TABLE IF NOT EXISTS auth_limite (
    cle CHAR(64) PRIMARY KEY,
    tentatives INT UNSIGNED NOT NULL,
    expire_le DATETIME NOT NULL,
    INDEX idx_auth_expire (expire_le)
) ENGINE=InnoDB;
