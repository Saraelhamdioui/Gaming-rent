-- Base de données : gamingrent
CREATE DATABASE IF NOT EXISTS gamingrent CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gamingrent;

CREATE TABLE IF NOT EXISTS utilisateur (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(80) NOT NULL,
  prenom VARCHAR(80) NOT NULL,
  surnom VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  email_recuperation VARCHAR(150) NULL,
  email_recuperation_verified_at DATETIME NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  telephone VARCHAR(20),
  adresse VARCHAR(255),
  ville VARCHAR(80),
  role ENUM('client','partenaire','admin') NOT NULL DEFAULT 'client',
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  double_auth_active BOOLEAN NOT NULL DEFAULT TRUE,
  date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_utilisateur_email_recuperation (email_recuperation)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS email_recovery_verification (
  utilisateur_id INT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
  expire_le DATETIME NOT NULL,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS code_2fa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  date_expiration DATETIME NOT NULL,
  utilise BOOLEAN NOT NULL DEFAULT FALSE,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categorie (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(80) NOT NULL UNIQUE,
  actif BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS objet (
  id INT AUTO_INCREMENT PRIMARY KEY,
  partenaire_id INT NOT NULL,
  categorie_id INT NOT NULL,
  nom VARCHAR(120) NOT NULL,
  description TEXT,
  photo VARCHAR(255),
  FOREIGN KEY (partenaire_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  FOREIGN KEY (categorie_id) REFERENCES categorie(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS annonce (
  id INT AUTO_INCREMENT PRIMARY KEY,
  objet_id INT NOT NULL,
  prix_jour DECIMAL(8,2) NOT NULL CHECK (prix_jour > 0),
  frais_livraison DECIMAL(8,2) NOT NULL DEFAULT 0 CHECK (frais_livraison >= 0),
  ville VARCHAR(80) NOT NULL,
  latitude DECIMAL(9,6),
  longitude DECIMAL(9,6),
  bloquee BOOLEAN NOT NULL DEFAULT FALSE,
  date_disponibilite DATE NOT NULL,
  heure_disponibilite TIME NULL,
  date_fin_disponibilite DATE NULL,
  heure_fin_disponibilite TIME NULL,
  statut ENUM('active','archivee') NOT NULL DEFAULT 'active',
  premium_debut DATE NULL,
  premium_fin DATE NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (objet_id) REFERENCES objet(id) ON DELETE CASCADE,
  INDEX idx_recherche (ville, statut, prix_jour)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messagerie_conversation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  annonce_id INT NOT NULL,
  client_id INT NOT NULL,
  partenaire_id INT NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_messagerie_annonce_client (annonce_id, client_id),
  FOREIGN KEY (annonce_id) REFERENCES annonce(id) ON DELETE CASCADE,
  FOREIGN KEY (client_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  FOREIGN KEY (partenaire_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  INDEX idx_messagerie_client (client_id, modifie_le),
  INDEX idx_messagerie_partenaire (partenaire_id, modifie_le)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messagerie_message (
  id INT AUTO_INCREMENT PRIMARY KEY,
  conversation_id INT NOT NULL,
  sender_id INT NOT NULL,
  contenu VARCHAR(2000) NOT NULL,
  date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  lu_le DATETIME NULL,
  FOREIGN KEY (conversation_id) REFERENCES messagerie_conversation(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  INDEX idx_messagerie_message_thread (conversation_id, id),
  INDEX idx_messagerie_message_unread (conversation_id, sender_id, lu_le)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  annonce_id INT NOT NULL,
  client_id INT NOT NULL,
  date_debut DATE NOT NULL,
  heure_debut TIME NULL,
  date_fin DATE NOT NULL,
  heure_fin TIME NULL,
  livraison BOOLEAN NOT NULL DEFAULT FALSE,
  frais_livraison DECIMAL(8,2) NOT NULL DEFAULT 0,
  adresse_livraison VARCHAR(255) NULL,
  prix_total DECIMAL(10,2) NOT NULL,
  etat_remise ENUM('a_preparer','prete','en_cours','effectuee') NOT NULL DEFAULT 'a_preparer',
  statut ENUM('en_attente','confirmee','en_cours','terminee','refusee','annulee','expiree') NOT NULL DEFAULT 'en_attente',
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (date_fin >= date_debut),
  FOREIGN KEY (annonce_id) REFERENCES annonce(id),
  FOREIGN KEY (client_id) REFERENCES utilisateur(id),
  INDEX idx_dispo (annonce_id, date_debut, date_fin)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS evaluation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL,
  auteur_id INT NOT NULL,
  cible ENUM('objet','partenaire','client') NOT NULL,
  note TINYINT NOT NULL CHECK (note BETWEEN 1 AND 5),
  commentaire TEXT,
  date_soumission DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  masque BOOLEAN NOT NULL DEFAULT FALSE,
  visible BOOLEAN NOT NULL DEFAULT FALSE,
  FOREIGN KEY (reservation_id) REFERENCES reservation(id) ON DELETE CASCADE,
  FOREIGN KEY (auteur_id) REFERENCES utilisateur(id),
  UNIQUE KEY uq_eval (reservation_id, auteur_id, cible)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS abonnement (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  categorie_id INT NULL,
  ville VARCHAR(80) NULL,
  FOREIGN KEY (client_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  FOREIGN KEY (categorie_id) REFERENCES categorie(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS favori (
  utilisateur_id INT NOT NULL,
  annonce_id INT NOT NULL,
  date_ajout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (utilisateur_id, annonce_id),
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  FOREIGN KEY (annonce_id) REFERENCES annonce(id) ON DELETE CASCADE,
  INDEX idx_favori_annonce (annonce_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notification (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  annonce_id INT NOT NULL,
  type ENUM('ajout','modification') NOT NULL,
  lue BOOLEAN NOT NULL DEFAULT FALSE,
  email_envoye_le DATETIME NULL,
  date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  FOREIGN KEY (annonce_id) REFERENCES annonce(id) ON DELETE CASCADE
) ENGINE=InnoDB;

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

CREATE OR REPLACE VIEW vue_fiche_client AS
SELECT u.id, u.surnom,
       (SELECT ROUND(AVG(e.note),2) FROM evaluation e JOIN reservation r ON r.id=e.reservation_id
        WHERE r.client_id=u.id AND e.cible='client' AND e.visible=TRUE) AS note_moyenne,
       (SELECT COUNT(*) FROM evaluation e JOIN reservation r ON r.id=e.reservation_id
        WHERE r.client_id=u.id AND e.cible='client' AND e.visible=TRUE) AS nombre_avis,
       (SELECT COUNT(DISTINCT a.objet_id) FROM reservation r JOIN annonce a ON a.id=r.annonce_id
        WHERE r.client_id=u.id AND r.statut='terminee') AS nombre_objets_loues
FROM utilisateur u
WHERE u.role='client';

CREATE OR REPLACE VIEW vue_annonces_recherche AS
SELECT a.id AS annonce_id, o.nom AS nom, o.nom AS objet, o.description, o.categorie_id,
       o.photo, c.nom AS categorie,
       a.prix_jour,a.frais_livraison,a.ville,a.latitude,a.longitude,p.surnom AS surnom_partenaire,
       a.date_disponibilite, a.heure_disponibilite,
       a.date_fin_disponibilite, a.heure_fin_disponibilite,
       a.date_creation,
       (a.premium_fin IS NOT NULL AND a.premium_fin>=CURDATE()) AS est_premium,
       (SELECT ROUND(AVG(e.note),2) FROM evaluation e JOIN reservation r ON r.id=e.reservation_id
        WHERE r.annonce_id=a.id AND e.cible='objet' AND e.visible=TRUE) AS note_objet,
       (SELECT ROUND(AVG(e.note),2) FROM evaluation e
        JOIN reservation r ON r.id=e.reservation_id
        JOIN annonce a2 ON a2.id=r.annonce_id JOIN objet o2 ON o2.id=a2.objet_id
        WHERE o2.partenaire_id=p.id AND e.cible='partenaire' AND e.visible=TRUE) AS note_partenaire
FROM annonce a
JOIN objet o ON o.id=a.objet_id
JOIN categorie c ON c.id=o.categorie_id
JOIN utilisateur p ON p.id=o.partenaire_id
WHERE a.statut='active'
  AND (
    a.date_fin_disponibilite IS NULL
    OR TIMESTAMP(a.date_fin_disponibilite, COALESCE(a.heure_fin_disponibilite, '23:59:59')) >= NOW()
  );

DROP TRIGGER IF EXISTS trg_reservation_chevauchement;
DELIMITER //
CREATE TRIGGER trg_reservation_chevauchement
BEFORE INSERT ON reservation
FOR EACH ROW
BEGIN
  IF EXISTS (
    SELECT 1 FROM reservation
    WHERE annonce_id=NEW.annonce_id
      AND (
        (statut = 'en_attente'
          AND date_creation > DATE_SUB(NOW(), INTERVAL 24 HOUR)
          AND TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) > NOW())
        OR (
          statut IN ('confirmee','en_cours')
          AND TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) > NOW()
        )
      )
      AND TIMESTAMP(NEW.date_debut, COALESCE(NEW.heure_debut, '00:00:00'))
          < TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59'))
      AND TIMESTAMP(NEW.date_fin, COALESCE(NEW.heure_fin, '23:59:59'))
          > TIMESTAMP(date_debut, COALESCE(heure_debut, '00:00:00'))
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Objet déjà réservé sur cette période';
  END IF;
END//
DELIMITER ;

INSERT IGNORE INTO categorie(nom) VALUES ('Jeux de société'),('Jeux vidéo'),('Matériel gaming');

-- Tables du module authentification (installation complète).
-- Migration additive : aucune suppression de compte ni de donnée.

CREATE TABLE IF NOT EXISTS auth_limite (
    cle CHAR(64) PRIMARY KEY,
    tentatives INT UNSIGNED NOT NULL,
    expire_le DATETIME NOT NULL,
    INDEX idx_auth_expire (expire_le)
) ENGINE=InnoDB;
-- Un seul jeton actif par utilisateur ; seul son condensat est stocké.
CREATE TABLE IF NOT EXISTS password_reset (
    utilisateur_id INT PRIMARY KEY,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB;
