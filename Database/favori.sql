USE gamingrent;

CREATE TABLE IF NOT EXISTS favori (
  utilisateur_id INT NOT NULL,
  annonce_id INT NOT NULL,
  date_ajout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (utilisateur_id, annonce_id),
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  FOREIGN KEY (annonce_id) REFERENCES annonce(id) ON DELETE CASCADE,
  INDEX idx_favori_annonce (annonce_id)
) ENGINE=InnoDB;
