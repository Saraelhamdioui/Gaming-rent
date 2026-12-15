-- Migration idempotente pour les bases existantes.
USE gamingrent;

SET @has_listing_start_time = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'annonce'
      AND COLUMN_NAME = 'heure_disponibilite'
);
SET @listing_start_time_ddl = IF(
    @has_listing_start_time = 0,
    'ALTER TABLE annonce ADD COLUMN heure_disponibilite TIME NULL AFTER date_disponibilite',
    'SELECT 1'
);
PREPARE add_listing_start_time FROM @listing_start_time_ddl;
EXECUTE add_listing_start_time;
DEALLOCATE PREPARE add_listing_start_time;

SET @has_listing_end_time = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'annonce'
      AND COLUMN_NAME = 'heure_fin_disponibilite'
);
SET @listing_end_time_ddl = IF(
    @has_listing_end_time = 0,
    'ALTER TABLE annonce ADD COLUMN heure_fin_disponibilite TIME NULL AFTER date_fin_disponibilite',
    'SELECT 1'
);
PREPARE add_listing_end_time FROM @listing_end_time_ddl;
EXECUTE add_listing_end_time;
DEALLOCATE PREPARE add_listing_end_time;

SET @has_reservation_start_time = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reservation'
      AND COLUMN_NAME = 'heure_debut'
);
SET @reservation_start_time_ddl = IF(
    @has_reservation_start_time = 0,
    'ALTER TABLE reservation ADD COLUMN heure_debut TIME NULL AFTER date_debut',
    'SELECT 1'
);
PREPARE add_reservation_start_time FROM @reservation_start_time_ddl;
EXECUTE add_reservation_start_time;
DEALLOCATE PREPARE add_reservation_start_time;

SET @has_reservation_end_time = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reservation'
      AND COLUMN_NAME = 'heure_fin'
);
SET @reservation_end_time_ddl = IF(
    @has_reservation_end_time = 0,
    'ALTER TABLE reservation ADD COLUMN heure_fin TIME NULL AFTER date_fin',
    'SELECT 1'
);
PREPARE add_reservation_end_time FROM @reservation_end_time_ddl;
EXECUTE add_reservation_end_time;
DEALLOCATE PREPARE add_reservation_end_time;

SET @has_expired_reservation_status = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reservation'
      AND COLUMN_NAME = 'statut'
      AND LOCATE('expiree', COLUMN_TYPE) > 0
);
SET @expired_reservation_status_ddl = IF(
    @has_expired_reservation_status = 0,
    'ALTER TABLE reservation MODIFY COLUMN statut ENUM(''en_attente'',''confirmee'',''en_cours'',''terminee'',''refusee'',''annulee'',''expiree'') NOT NULL DEFAULT ''en_attente''',
    'SELECT 1'
);
PREPARE add_expired_reservation_status FROM @expired_reservation_status_ddl;
EXECUTE add_expired_reservation_status;
DEALLOCATE PREPARE add_expired_reservation_status;

CREATE OR REPLACE VIEW vue_annonces_recherche AS
SELECT a.id AS annonce_id, o.nom AS nom, o.nom AS objet, o.description, o.categorie_id,
       o.photo, c.nom AS categorie,
       a.prix_jour, a.frais_livraison, a.ville, a.latitude, a.longitude,
       p.surnom AS surnom_partenaire,
       a.date_disponibilite, a.heure_disponibilite,
       a.date_fin_disponibilite, a.heure_fin_disponibilite,
       a.date_creation,
       (a.premium_fin IS NOT NULL AND a.premium_fin >= CURDATE()) AS est_premium,
       (SELECT ROUND(AVG(e.note), 2)
        FROM evaluation e JOIN reservation r ON r.id = e.reservation_id
        WHERE r.annonce_id = a.id AND e.cible = 'objet' AND e.visible = TRUE) AS note_objet,
       (SELECT ROUND(AVG(e.note), 2)
        FROM evaluation e
        JOIN reservation r ON r.id = e.reservation_id
        JOIN annonce a2 ON a2.id = r.annonce_id
        JOIN objet o2 ON o2.id = a2.objet_id
        WHERE o2.partenaire_id = p.id AND e.cible = 'partenaire' AND e.visible = TRUE) AS note_partenaire
FROM annonce a
JOIN objet o ON o.id = a.objet_id
JOIN categorie c ON c.id = o.categorie_id
JOIN utilisateur p ON p.id = o.partenaire_id
WHERE a.statut = 'active'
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
        WHERE annonce_id = NEW.annonce_id
          AND (
              (statut = 'en_attente'
                AND date_creation > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                AND TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) > NOW())
              OR (
                  statut IN ('confirmee', 'en_cours')
                  AND TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59')) > NOW()
              )
          )
          AND TIMESTAMP(NEW.date_debut, COALESCE(NEW.heure_debut, '00:00:00'))
              < TIMESTAMP(date_fin, COALESCE(heure_fin, '23:59:59'))
          AND TIMESTAMP(NEW.date_fin, COALESCE(NEW.heure_fin, '23:59:59'))
              > TIMESTAMP(date_debut, COALESCE(heure_debut, '00:00:00'))
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Objet déjà réservé pendant cette période';
    END IF;
END//
DELIMITER ;
