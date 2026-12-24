-- GAMING RENT | Installation complète et données de démonstration
-- MySQL 8 / MariaDB (XAMPP). Encodage UTF-8.
-- IMPORTANT : importer UNE FOIS dans une base NEUVE ET VIDE sélectionnée.
-- Aucun DROP DATABASE, DROP TABLE, ni changement de base automatique.
-- Exemple local : créer gamingrent_demo en utf8mb4_unicode_ci dans phpMyAdmin.
-- Ce fichier n'est pas un export de votre base personnelle ou de production.
-- Il reprend le schéma de la version fournie du projet original avant V3 et les 40 annonces
-- des trois scripts de données, avec leurs noms, descriptions, tarifs et photos.
-- Les comptes, réservations, avis, messages et autres scénarios sont fictifs.
-- Les 11 migrations complémentaires sont déjà intégrées au schéma de référence.
-- Ne pas rejouer les anciens fichiers de migration sur cette installation.
--
-- COMPTES DE TEST : quatre clients et deux partenaires avec les adresses fournies.
-- Admin : zarki.yasmine@etu.uae.ac.ma.
-- Les 40 annonces sont reparties entre les deux partenaires (20 chacun).
-- 2FA active, MAIL_MODE=smtp, MAIL_LOG_CODES=0. Aucun code precree.
-- Mots de passe de demonstration communs par role, hashes PHP bcrypt uniques.
-- Ne pas utiliser ces mots de passe faibles sur un site public.
-- Ne pas publier ce fichier contenant des adresses personnelles dans un depot public.
-- Les comptes sont des profils de demonstration, pas des copies des comptes existants.
-- Obtenir l'accord des titulaires des adresses avant de lancer les tests par email.
-- Les images sont des chemins vers les fichiers existants du projet, pas des BLOB.
-- Les tables de codes, jetons et limites d'authentification restent vides.
-- Le module de paiement non fourni dans cette version n'est pas inventé ici.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+00:00';

-- 1. Structure : tables, vues, trigger

CREATE TABLE utilisateur (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE email_recovery_verification (
  utilisateur_id INT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
  expire_le DATETIME NOT NULL,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE code_2fa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  date_expiration DATETIME NOT NULL,
  utilise BOOLEAN NOT NULL DEFAULT FALSE,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categorie (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(80) NOT NULL UNIQUE,
  actif BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE objet (
  id INT AUTO_INCREMENT PRIMARY KEY,
  partenaire_id INT NOT NULL,
  categorie_id INT NOT NULL,
  nom VARCHAR(120) NOT NULL,
  description TEXT,
  photo VARCHAR(255),
  FOREIGN KEY (partenaire_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  FOREIGN KEY (categorie_id) REFERENCES categorie(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE objet_photo (
  id INT AUTO_INCREMENT PRIMARY KEY,
  objet_id INT NOT NULL,
  chemin VARCHAR(255) NOT NULL,
  FOREIGN KEY (objet_id) REFERENCES objet(id) ON DELETE CASCADE,
  INDEX idx_objet_photo_objet (objet_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE annonce (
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
  premium_duree SMALLINT NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (objet_id) REFERENCES objet(id) ON DELETE CASCADE,
  INDEX idx_recherche (ville, statut, prix_jour)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messagerie_conversation (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messagerie_message (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reservation (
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
  prix_jour_applique DECIMAL(8,2) NOT NULL DEFAULT 0,
  remise_pourcentage DECIMAL(5,2) NOT NULL DEFAULT 0,
  etat_remise ENUM('a_preparer','prete','en_cours','effectuee') NOT NULL DEFAULT 'a_preparer',
  statut ENUM('en_attente','confirmee','en_cours','terminee','refusee','annulee','expiree') NOT NULL DEFAULT 'en_attente',
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (date_fin >= date_debut),
  FOREIGN KEY (annonce_id) REFERENCES annonce(id),
  FOREIGN KEY (client_id) REFERENCES utilisateur(id),
  INDEX idx_dispo (annonce_id, date_debut, date_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE evaluation (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE abonnement (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  categorie_id INT NULL,
  ville VARCHAR(80) NULL,
  FOREIGN KEY (client_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  FOREIGN KEY (categorie_id) REFERENCES categorie(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE favori (
  utilisateur_id INT NOT NULL,
  annonce_id INT NOT NULL,
  date_ajout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (utilisateur_id, annonce_id),
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  FOREIGN KEY (annonce_id) REFERENCES annonce(id) ON DELETE CASCADE,
  INDEX idx_favori_annonce (annonce_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  annonce_id INT NULL,
  reservation_id INT NULL,
  type VARCHAR(48) NOT NULL,
  event_key VARCHAR(160) NULL,
  lue BOOLEAN NOT NULL DEFAULT FALSE,
  email_envoye_le DATETIME NULL,
  date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_notification_event (utilisateur_id, event_key),
  INDEX idx_notification_user_unread (utilisateur_id, lue, date_envoi),
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  FOREIGN KEY (annonce_id) REFERENCES annonce(id) ON DELETE CASCADE,
  FOREIGN KEY (reservation_id) REFERENCES reservation(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rappel_avis (
  reservation_id INT NOT NULL,
  utilisateur_id INT NOT NULL,
  envoye_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (reservation_id, utilisateur_id),
  FOREIGN KEY (reservation_id) REFERENCES reservation(id) ON DELETE CASCADE,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reclamation (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE VIEW vue_fiche_client AS
SELECT u.id, u.surnom,
       (SELECT ROUND(AVG(e.note),2) FROM evaluation e JOIN reservation r ON r.id=e.reservation_id
        WHERE r.client_id=u.id AND e.cible='client' AND e.visible=TRUE) AS note_moyenne,
       (SELECT COUNT(*) FROM evaluation e JOIN reservation r ON r.id=e.reservation_id
        WHERE r.client_id=u.id AND e.cible='client' AND e.visible=TRUE) AS nombre_avis,
       (SELECT COUNT(DISTINCT a.objet_id) FROM reservation r JOIN annonce a ON a.id=r.annonce_id
        WHERE r.client_id=u.id AND r.statut='terminee') AS nombre_objets_loues
FROM utilisateur u
WHERE u.role='client';

CREATE VIEW vue_annonces_recherche AS
SELECT a.id AS annonce_id, o.nom AS nom, o.nom AS objet, o.description, o.categorie_id,
       o.photo, c.nom AS categorie,
       a.prix_jour,a.frais_livraison,a.ville,a.latitude,a.longitude,p.surnom AS surnom_partenaire,
       a.date_disponibilite, a.heure_disponibilite,
       a.date_fin_disponibilite, a.heure_fin_disponibilite,
       a.date_creation,
       (a.premium_debut IS NOT NULL AND a.premium_debut<=CURDATE()
        AND a.premium_fin>=CURDATE()) AS est_premium,
       a.premium_duree,
       CASE WHEN a.premium_debut <= CURDATE() AND a.premium_fin >= CURDATE()
            THEN CASE a.premium_duree WHEN 7 THEN 10 WHEN 15 THEN 15 WHEN 30 THEN 20 ELSE 0 END
            ELSE 0 END AS remise_pourcentage,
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


-- Tables du module authentification (installation complète).
-- Tables techniques initialement vides.

CREATE TABLE auth_limite (
    cle CHAR(64) PRIMARY KEY,
    tentatives INT UNSIGNED NOT NULL,
    expire_le DATETIME NOT NULL,
    INDEX idx_auth_expire (expire_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Un seul jeton actif par utilisateur ; seul son condensat est stocké.
CREATE TABLE password_reset (
    utilisateur_id INT PRIMARY KEY,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Données de démonstration
START TRANSACTION;

INSERT INTO utilisateur (id, nom, prenom, surnom, email, mot_de_passe, ville, role, actif, double_auth_active, date_inscription) VALUES
  (1, 'Demo', 'Partenaire1', 'partenaire1', 'houdarabih37@gmail.com', '$2y$12$BlZmGxOnW1zQHBR6iJ5BD.AVeiK2hb4sTiR1MKbZHuT8e69lRLojG', 'Tétouan', 'partenaire', TRUE, TRUE, DATE_SUB(NOW(), INTERVAL 60 DAY)),
  (2, 'Demo', 'Partenaire2', 'partenaire2', 'rabih.houda1@etu.uae.ac.ma', '$2y$12$9FKJYSxUK..HW3adm0p3KOOrueF/zsVw7e8/1sikZMmTk0TJlFTV.', 'Tanger', 'partenaire', TRUE, TRUE, DATE_SUB(NOW(), INTERVAL 60 DAY)),
  (5, 'Demo', 'Client1', 'client1', 'houdarabihh@gmail.com', '$2y$12$.huyDxp6Rf6wubD2NJd4vOjv8AVuO1NsC7eElhRUGd2tyST3HY.1m', 'Tétouan', 'client', TRUE, TRUE, DATE_SUB(NOW(), INTERVAL 60 DAY)),
  (6, 'Demo', 'Client2', 'client2', 'meryemmrym289@gmail.com', '$2y$12$3aUnp/3U5ovcOkkNYtMNdO/OH7AaWxwdO47uJHwCD16MUT7nHXiam', 'Tanger', 'client', TRUE, TRUE, DATE_SUB(NOW(), INTERVAL 60 DAY)),
  (7, 'Demo', 'Client3', 'client3', 'elfaizemariam@gmail.com', '$2y$12$H7fwJesVZuIauLZMY8n1x.T9m5BOXj/dqPDnJML21JJAF9gFr0vPi', 'Casablanca', 'client', TRUE, TRUE, DATE_SUB(NOW(), INTERVAL 60 DAY)),
  (9, 'Demo', 'Client4', 'client4', 'ssss45mmmm@gmail.com', '$2y$12$0Kj.v/H5GEiHHKngjNREtuvpv2AmPQD3C6LFBJr3f7239fULDNugu', 'Rabat', 'client', TRUE, TRUE, DATE_SUB(NOW(), INTERVAL 60 DAY)),
  (8, 'Demo', 'Admin', 'admin', 'zarki.yasmine@etu.uae.ac.ma', '$2y$12$aBPeh2DA4pxzrNNwvmXPOeQFX/2S049aInLO8e3gaySJj7p9qc7Bi', 'Tétouan', 'admin', TRUE, TRUE, DATE_SUB(NOW(), INTERVAL 60 DAY));

INSERT INTO categorie (id, nom) VALUES
  (1, 'Jeux de société'),
  (2, 'Jeux vidéo'),
  (3, 'Matériel gaming');

INSERT INTO objet (id, partenaire_id, categorie_id, nom, description, photo) VALUES
  (2, 1, 3, 'PlayStation 5 Slim Edition', 'Console PS5 Slim en excellent état, avec manette DualSense et câbles.', '/assets/images/products/objet_02.jpg'),
  (3, 1, 3, 'PlayStation 4 Slim 1 To', 'PS4 Slim avec stockage 1 To, testée et prête à jouer.', '/assets/images/products/objet_03.jpg'),
  (4, 1, 3, 'Manette DualSense blanche', 'Manette PS5 sans fil, confortable et entièrement fonctionnelle.', '/assets/images/products/objet_04.jpg'),
  (5, 1, 3, 'Casque gaming HyperX', 'Casque audio gaming avec microphone intégré et son immersif.', '/assets/images/products/objet_05.jpg'),
  (6, 1, 3, 'PC portable ASUS TUF Gaming', 'PC portable gaming performant pour les jeux et le travail.', '/assets/images/products/objet_06.jpg'),
  (7, 1, 3, 'Casque de réalité virtuelle Meta Quest', 'Casque VR autonome pour profiter d''expériences immersives.', '/assets/images/products/objet_07.jpg'),
  (8, 1, 3, 'Nintendo Switch OLED', 'Console Nintendo Switch OLED avec Joy-Con et station d''accueil.', '/assets/images/products/objet_08.jpg'),
  (9, 1, 3, 'Setup gaming RGB complet', 'Installation gaming avec éclairage RGB et accessoires.', '/assets/images/products/objet_09.jpg'),
  (10, 1, 1, 'Pack Monopoly classique', 'Jeu de société Monopoly complet, idéal pour une soirée en famille.', '/assets/images/products/objet_10.jpg'),
  (11, 1, 2, 'Jeu vidéo aventure PS5', 'Jeu d''aventure PS5 en bon état, disponible à la location.', '/assets/images/products/objet_11.jpg'),
  (12, 2, 3, 'Xbox Series X 1 To', 'Console Xbox Series X avec manette et câbles d''origine.', '/assets/images/products/objet_12.jpg'),
  (13, 2, 3, 'PlayStation 4 Pro', 'PS4 Pro en bon état, adaptée aux jeux en haute résolution.', '/assets/images/products/objet_13.jpg'),
  (14, 2, 3, 'Manette Xbox sans fil', 'Manette Xbox sans fil, compatible avec les consoles Xbox.', '/assets/images/products/objet_14.jpg'),
  (15, 2, 3, 'Casque gaming Logitech G', 'Casque Logitech avec microphone réglable et son clair.', '/assets/images/products/objet_15.jpg'),
  (16, 2, 3, 'PC Gaming MSI', 'Ordinateur MSI conçu pour le gaming, avec clavier rétroéclairé.', '/assets/images/products/objet_16.jpg'),
  (17, 2, 3, 'Volant Logitech G29', 'Volant de simulation avec pédalier pour jeux de course.', '/assets/images/products/objet_17.jpg'),
  (18, 2, 3, 'Steam Deck', 'Console portable Steam Deck pour jouer à sa bibliothèque PC.', '/assets/images/products/objet_18.jpg'),
  (19, 2, 3, 'Écran gaming 27 pouces', 'Écran gaming 27 pouces, idéal pour un setup de jeu.', '/assets/images/products/objet_19.jpg'),
  (20, 2, 1, 'Jeu de société Catan', 'Jeu de stratégie Catan avec ses accessoires complets.', '/assets/images/products/objet_20.jpg'),
  (21, 2, 2, 'Pack jeux Nintendo Switch', 'Sélection de jeux Nintendo Switch pour tous les goûts.', '/assets/images/products/objet_21.jpg'),
  (22, 1, 3, 'Xbox Series S', 'Console Xbox Series S compacte avec manette et alimentation.', '/assets/images/products/objet_22.jpg'),
  (23, 1, 3, 'PlayStation 5 édition standard', 'Console PS5 avec lecteur de disque et une manette.', '/assets/images/products/objet_23.jpg'),
  (24, 1, 3, 'Manette DualSense noire', 'Manette DualSense noire, testée et prête à l''utilisation.', '/assets/images/products/objet_24.jpg'),
  (25, 1, 3, 'Casque SteelSeries Arctis', 'Casque gaming SteelSeries avec microphone et coussinets confortables.', '/assets/images/products/objet_25.jpg'),
  (26, 1, 3, 'PC portable Lenovo Legion', 'PC portable Lenovo Legion pour gaming et applications exigeantes.', '/assets/images/products/objet_26.jpg'),
  (27, 1, 3, 'Nintendo Switch Lite', 'Console Switch Lite légère et pratique pour jouer en déplacement.', '/assets/images/products/objet_27.jpg'),
  (28, 1, 3, 'Clavier mécanique RGB', 'Clavier mécanique rétroéclairé RGB pour setup gaming.', '/assets/images/products/objet_28.jpg'),
  (29, 1, 3, 'Souris gaming Logitech', 'Souris gaming précise avec boutons programmables.', '/assets/images/products/objet_29.jpg'),
  (30, 1, 1, 'Pack Scrabble', 'Jeu Scrabble complet pour des parties en famille ou entre amis.', '/assets/images/products/objet_30.jpg'),
  (31, 1, 2, 'Jeu de société Dixit', 'Jeu Dixit avec cartes illustrées, idéal pour jouer en groupe.', '/assets/images/products/objet_31.jpg'),
  (32, 2, 3, 'PlayStation 5 Digital', 'Console PS5 édition digitale avec manette et câbles.', '/assets/images/products/objet_32.jpg'),
  (33, 2, 3, 'Xbox One X', 'Console Xbox One X en bon état avec une manette.', '/assets/images/products/objet_33.jpg'),
  (34, 2, 3, 'Manette Nintendo Switch Pro', 'Manette Pro Controller pour Nintendo Switch.', '/assets/images/products/objet_34.jpg'),
  (35, 2, 3, 'Microphone USB streaming', 'Microphone USB adapté au streaming, aux appels et à l''enregistrement.', '/assets/images/products/objet_35.jpg'),
  (36, 2, 3, 'Écran gaming incurvé 32 pouces', 'Écran incurvé grand format pour une expérience gaming immersive.', '/assets/images/products/objet_36.jpg'),
  (37, 2, 3, 'Casque VR PlayStation', 'Casque de réalité virtuelle compatible PlayStation avec accessoires.', '/assets/images/products/objet_37.jpg'),
  (38, 2, 3, 'Console rétro portable', 'Console portable rétro avec plusieurs jeux intégrés.', '/assets/images/products/objet_38.jpg'),
  (39, 2, 3, 'Chaise gaming ergonomique', 'Chaise gaming réglable avec dossier inclinable.', '/assets/images/products/objet_39.jpg'),
  (40, 2, 1, 'Pack jeux de société familial', 'Lot de jeux de société pour partager des moments en famille.', '/assets/images/products/objet_40.jpg'),
  (41, 2, 2, 'Jeu vidéo sport PS4', 'Jeu vidéo de sport sur PS4, en bon état et prêt à jouer.', '/assets/images/products/objet_41.jpg');

INSERT INTO annonce (id, objet_id, prix_jour, frais_livraison, ville, latitude, longitude, date_disponibilite, heure_disponibilite, date_fin_disponibilite, heure_fin_disponibilite, statut, premium_debut, premium_fin, date_creation) VALUES
  (2, 2, 150.00, 30, 'Tétouan', 35.5785, -5.3684, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (3, 3, 100.00, 25, 'Martil', 35.6167, -5.275, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (4, 4, 30.00, 10, 'Tanger', 35.7595, -5.834, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (5, 5, 35.00, 10, 'Chefchaouen', 35.1688, -5.2636, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (6, 6, 190.00, 40, 'Casablanca', 33.5731, -7.5898, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (7, 7, 110.00, 25, 'Rabat', 34.0209, -6.8416, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (8, 8, 75.00, 15, 'Marrakech', 31.6295, -7.9811, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (9, 9, 140.00, 30, 'Agadir', 30.4278, -9.5981, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (10, 10, 25.00, 10, 'Fès', 34.0331, -5.0003, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (11, 11, 40.00, 10, 'Nador', 35.1681, -2.9335, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (12, 12, 145.00, 30, 'Tanger', 35.7595, -5.834, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (13, 13, 105.00, 25, 'Chefchaouen', 35.1688, -5.2636, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (14, 14, 28.00, 10, 'Casablanca', 33.5731, -7.5898, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (15, 15, 38.00, 10, 'Rabat', 34.0209, -6.8416, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (16, 16, 200.00, 40, 'Marrakech', 31.6295, -7.9811, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (17, 17, 85.00, 25, 'Agadir', 30.4278, -9.5981, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (18, 18, 90.00, 15, 'Fès', 34.0331, -5.0003, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (19, 19, 65.00, 30, 'Nador', 35.1681, -2.9335, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (20, 20, 30.00, 10, 'Tétouan', 35.5785, -5.3684, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (21, 21, 45.00, 10, 'Martil', 35.6167, -5.275, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (22, 22, 95.00, 30, 'Casablanca', 33.5731, -7.5898, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (23, 23, 155.00, 25, 'Rabat', 34.0209, -6.8416, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (24, 24, 32.00, 10, 'Marrakech', 31.6295, -7.9811, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (25, 25, 42.00, 10, 'Agadir', 30.4278, -9.5981, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (26, 26, 210.00, 40, 'Fès', 34.0331, -5.0003, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (27, 27, 60.00, 25, 'Nador', 35.1681, -2.9335, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (28, 28, 25.00, 15, 'Tétouan', 35.5785, -5.3684, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (29, 29, 18.00, 30, 'Martil', 35.6167, -5.275, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (30, 30, 20.00, 10, 'Tanger', 35.7595, -5.834, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (31, 31, 25.00, 10, 'Chefchaouen', 35.1688, -5.2636, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (32, 32, 140.00, 30, 'Rabat', 34.0209, -6.8416, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (33, 33, 80.00, 25, 'Marrakech', 31.6295, -7.9811, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (34, 34, 30.00, 10, 'Agadir', 30.4278, -9.5981, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (35, 35, 35.00, 10, 'Fès', 34.0331, -5.0003, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (36, 36, 85.00, 40, 'Nador', 35.1681, -2.9335, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (37, 37, 75.00, 25, 'Tétouan', 35.5785, -5.3684, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (38, 38, 35.00, 15, 'Martil', 35.6167, -5.275, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (39, 39, 55.00, 30, 'Tanger', 35.7595, -5.834, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (40, 40, 40.00, 10, 'Chefchaouen', 35.1688, -5.2636, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (41, 41, 30.00, 10, 'Casablanca', 33.5731, -7.5898, DATE_SUB(CURDATE(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL, 'active', NULL, NULL, DATE_SUB(NOW(), INTERVAL 35 DAY));

INSERT INTO reservation (id, annonce_id, client_id, date_debut, heure_debut, date_fin, heure_fin, livraison, frais_livraison, adresse_livraison, prix_total, etat_remise, statut, date_creation) VALUES
  (1, 2, 5, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00:00', DATE_ADD(CURDATE(), INTERVAL 3 DAY), '18:00:00', FALSE, 0, NULL, 300.00, 'a_preparer', 'en_attente', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
  (2, 3, 5, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '10:00:00', DATE_ADD(CURDATE(), INTERVAL 6 DAY), '18:00:00', TRUE, 25, 'Adresse de démonstration, Martil', 225.00, 'prete', 'confirmee', DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (3, 4, 6, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:00:00', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '18:00:00', FALSE, 0, NULL, 120.00, 'effectuee', 'en_cours', DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (4, 10, 5, DATE_SUB(CURDATE(), INTERVAL 12 DAY), '10:00:00', DATE_SUB(CURDATE(), INTERVAL 11 DAY), '18:00:00', FALSE, 0, NULL, 50.00, 'effectuee', 'terminee', DATE_SUB(NOW(), INTERVAL 15 DAY)),
  (5, 12, 6, DATE_SUB(CURDATE(), INTERVAL 9 DAY), '10:00:00', DATE_SUB(CURDATE(), INTERVAL 8 DAY), '18:00:00', TRUE, 30, 'Adresse de démonstration, Tanger', 320.00, 'effectuee', 'terminee', DATE_SUB(NOW(), INTERVAL 13 DAY)),
  (6, 20, 7, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '10:00:00', DATE_SUB(CURDATE(), INTERVAL 4 DAY), '18:00:00', FALSE, 0, NULL, 60.00, 'effectuee', 'terminee', DATE_SUB(NOW(), INTERVAL 7 DAY)),
  (7, 22, 5, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '10:00:00', DATE_ADD(CURDATE(), INTERVAL 5 DAY), '18:00:00', FALSE, 0, NULL, 190.00, 'a_preparer', 'refusee', DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (8, 25, 6, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '10:00:00', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '18:00:00', FALSE, 0, NULL, 84.00, 'a_preparer', 'annulee', DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (9, 32, 7, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:00:00', DATE_SUB(CURDATE(), INTERVAL 2 DAY), '18:00:00', FALSE, 0, NULL, 280.00, 'a_preparer', 'expiree', DATE_SUB(NOW(), INTERVAL 5 DAY)),
  (10, 33, 7, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:00:00', DATE_ADD(CURDATE(), INTERVAL 4 DAY), '18:00:00', TRUE, 25, 'Adresse de démonstration, Marrakech', 185.00, 'a_preparer', 'en_attente', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
  (11, 40, 9, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:00:00', DATE_SUB(CURDATE(), INTERVAL 2 DAY), '18:00:00', FALSE, 0, NULL, 80.00, 'effectuee', 'terminee', DATE_SUB(NOW(), INTERVAL 5 DAY)),
  (12, 41, 9, DATE_ADD(CURDATE(), INTERVAL 8 DAY), '10:00:00', DATE_ADD(CURDATE(), INTERVAL 9 DAY), '18:00:00', FALSE, 0, NULL, 60.00, 'a_preparer', 'confirmee', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO evaluation (reservation_id, auteur_id, cible, note, commentaire, date_soumission, masque, visible) VALUES
  (4, 5, 'objet', 5, 'Matériel conforme à la description.', DATE_SUB(NOW(), INTERVAL 3 DAY), FALSE, TRUE),
  (4, 5, 'partenaire', 4, 'Communication claire et remise ponctuelle.', DATE_SUB(NOW(), INTERVAL 3 DAY), FALSE, TRUE),
  (4, 1, 'objet', 5, 'Objet rendu en bon état.', DATE_SUB(NOW(), INTERVAL 3 DAY), FALSE, TRUE),
  (4, 1, 'client', 5, 'Location sans incident.', DATE_SUB(NOW(), INTERVAL 3 DAY), FALSE, TRUE),
  (5, 6, 'objet', 5, 'Matériel conforme à la description.', DATE_SUB(NOW(), INTERVAL 3 DAY), FALSE, TRUE),
  (5, 6, 'partenaire', 4, 'Communication claire et remise ponctuelle.', DATE_SUB(NOW(), INTERVAL 3 DAY), FALSE, TRUE),
  (5, 2, 'objet', 5, 'Objet rendu en bon état.', DATE_SUB(NOW(), INTERVAL 3 DAY), FALSE, TRUE),
  (5, 2, 'client', 5, 'Location sans incident.', DATE_SUB(NOW(), INTERVAL 3 DAY), FALSE, TRUE),
  (6, 7, 'objet', 5, 'Matériel conforme à la description.', DATE_SUB(NOW(), INTERVAL 3 DAY), FALSE, TRUE),
  (6, 7, 'partenaire', 4, 'Communication claire et remise ponctuelle.', DATE_SUB(NOW(), INTERVAL 3 DAY), FALSE, TRUE),
  (6, 2, 'objet', 5, 'Objet rendu en bon état.', DATE_SUB(NOW(), INTERVAL 3 DAY), FALSE, TRUE),
  (6, 2, 'client', 5, 'Location sans incident.', DATE_SUB(NOW(), INTERVAL 3 DAY), FALSE, TRUE),
  (11, 9, 'objet', 4, 'Jeu complet et en bon état.', DATE_SUB(NOW(), INTERVAL 1 DAY), FALSE, FALSE),
  (11, 9, 'partenaire', 5, 'Remise rapide.', DATE_SUB(NOW(), INTERVAL 1 DAY), FALSE, FALSE);

INSERT INTO favori (utilisateur_id, annonce_id) VALUES
  (5, 2),
  (5, 10),
  (5, 21),
  (6, 3),
  (6, 12),
  (6, 28),
  (7, 20),
  (7, 32),
  (9, 41);

INSERT INTO abonnement (client_id, categorie_id, ville) VALUES
  (5, NULL, NULL),
  (5, 1, 'Tétouan'),
  (6, 3, NULL),
  (7, NULL, 'Casablanca');

INSERT INTO notification (utilisateur_id, annonce_id, type, lue, email_envoye_le, date_envoi) VALUES
  (5, 2, 'ajout', FALSE, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (5, 10, 'modification', TRUE, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (5, 20, 'ajout', FALSE, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (6, 12, 'ajout', FALSE, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (6, 22, 'modification', TRUE, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (9, 6, 'ajout', FALSE, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO messagerie_conversation (id, annonce_id, client_id, partenaire_id, cree_le, modifie_le) VALUES
  (1, 2, 5, 1, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 HOUR)),
  (2, 12, 6, 2, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 HOUR)),
  (3, 32, 7, 2, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 HOUR)),
  (4, 20, 7, 2, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 HOUR));

INSERT INTO messagerie_message (conversation_id, sender_id, contenu, date_envoi, lu_le) VALUES
  (1, 5, 'Bonjour, cet objet est-il disponible cette semaine ?', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (1, 1, 'Bonjour, oui. Vous pouvez consulter les dates disponibles dans le catalogue.', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (1, 5, 'Merci, je vais vérifier les dates.', DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL),
  (2, 6, 'Bonjour, cet objet est-il disponible cette semaine ?', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (2, 2, 'Bonjour, oui. Vous pouvez consulter les dates disponibles dans le catalogue.', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (2, 6, 'Merci, je vais vérifier les dates.', DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL),
  (3, 7, 'Bonjour, cet objet est-il disponible cette semaine ?', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (3, 2, 'Bonjour, oui. Vous pouvez consulter les dates disponibles dans le catalogue.', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (3, 7, 'Merci, je vais vérifier les dates.', DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL),
  (4, 7, 'Bonjour, cet objet est-il disponible cette semaine ?', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (4, 2, 'Bonjour, oui. Vous pouvez consulter les dates disponibles dans le catalogue.', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (4, 7, 'Merci, je vais vérifier les dates.', DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL);

INSERT INTO reclamation (auteur_id, reservation_id, sujet, message, statut, reponse, date_creation, date_maj) VALUES
  (5, 4, 'Accessoire manquant', 'Il manquait un accessoire lors de la remise.', 'ouverte', NULL, DATE_SUB(NOW(), INTERVAL 2 DAY), NULL),
  (6, 5, 'Question sur la livraison', 'Je souhaite vérifier les frais de livraison.', 'en_cours', 'Nous vérifions votre demande.', DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (7, 6, 'Remise du jeu', 'La remise a été retardée.', 'resolue', 'Le dossier a été traité.', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO rappel_avis (reservation_id, utilisateur_id, envoye_le) VALUES
  (11, 2, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- Initialisation des donnees Premium
UPDATE annonce
SET premium_duree = CASE id
    WHEN 2 THEN 7
    WHEN 12 THEN 15
    WHEN 22 THEN 30
    WHEN 32 THEN 15
END,
premium_fin = DATE_SUB(premium_fin, INTERVAL 1 DAY)
WHERE id IN (2, 12, 22, 32)
AND premium_duree IS NULL;

-- Initialisation des tarifs des reservations
UPDATE reservation r
JOIN annonce a ON a.id = r.annonce_id
SET r.prix_jour_applique = a.prix_jour
WHERE r.prix_jour_applique = 0;

COMMIT;

-- 3. Contrôles de fin d'installation (résultats attendus : 17 tables, 2 vues,
-- 1 trigger, 7 comptes, 40 annonces, 12 réservations, 14 avis).
SELECT TABLE_TYPE, COUNT(*) AS total FROM information_schema.TABLES
WHERE TABLE_SCHEMA=DATABASE() GROUP BY TABLE_TYPE;
SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE();
SELECT role, COUNT(*) AS total FROM utilisateur GROUP BY role;
SELECT c.nom AS categorie, COUNT(a.id) AS annonces FROM categorie c
LEFT JOIN objet o ON o.categorie_id=c.id LEFT JOIN annonce a ON a.objet_id=o.id GROUP BY c.id,c.nom;
SELECT statut, COUNT(*) AS total FROM reservation GROUP BY statut;
SELECT COUNT(*) AS annonces_visibles FROM vue_annonces_recherche;
SELECT COUNT(*) AS avis FROM evaluation;
