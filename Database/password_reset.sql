USE gamingrent;

-- Un seul jeton actif par utilisateur ; seul son condensat est stocké.
CREATE TABLE IF NOT EXISTS password_reset (
    utilisateur_id INT PRIMARY KEY,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;
