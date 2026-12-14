-- À exécuter UNE SEULE FOIS sur une base existante (sauvegardez-la avant).
-- Ajouts uniquement : aucune donnée n'est supprimée.
SET NAMES utf8mb4;
ALTER TABLE utilisateur ADD COLUMN actif BOOLEAN NOT NULL DEFAULT TRUE;
ALTER TABLE categorie ADD COLUMN actif BOOLEAN NOT NULL DEFAULT TRUE;
ALTER TABLE annonce ADD COLUMN bloquee BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE evaluation ADD COLUMN masque BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE notification ADD COLUMN email_envoye_le DATETIME NULL;
-- Les notifications déjà présentes ne sont pas renvoyées par e-mail.
UPDATE notification SET email_envoye_le = date_envoi;
-- Conserve les trois catégories actuellement proposées.
UPDATE categorie SET actif = FALSE WHERE nom NOT IN ('Jeux de société', 'Jeux vidéo', 'Matériel gaming');

CREATE TABLE IF NOT EXISTS rappel_avis (
  reservation_id INT NOT NULL,
  utilisateur_id INT NOT NULL,
  envoye_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (reservation_id, utilisateur_id),
  FOREIGN KEY (reservation_id) REFERENCES reservation(id) ON DELETE CASCADE,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reclamation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  auteur_id INT NOT NULL,
  reservation_id INT NULL,
  sujet VARCHAR(120) NOT NULL,
  message TEXT NOT NULL,
  statut ENUM('ouverte','en_cours','resolue','rejetee') NOT NULL DEFAULT 'ouverte',
  reponse TEXT NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_maj DATETIME NULL,
  FOREIGN KEY (auteur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  FOREIGN KEY (reservation_id) REFERENCES reservation(id) ON DELETE SET NULL
) ENGINE=InnoDB;
