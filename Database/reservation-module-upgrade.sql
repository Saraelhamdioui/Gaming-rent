-- Existing databases only; new installations get these fields from schema.sql.
ALTER TABLE reservation
    MODIFY COLUMN statut ENUM(
        'en_attente',
        'confirmee',
        'en_cours',
        'terminee',
        'refusee',
        'annulee',
        'expiree'
    ) NOT NULL DEFAULT 'en_attente';

SET @has_delivery_state = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reservation'
      AND COLUMN_NAME = 'etat_remise'
);
SET @delivery_state_ddl = IF(
    @has_delivery_state = 0,
    'ALTER TABLE reservation ADD COLUMN etat_remise ENUM(''a_preparer'',''prete'',''en_cours'',''effectuee'') NOT NULL DEFAULT ''a_preparer'' AFTER prix_total',
    'SELECT 1'
);
PREPARE add_delivery_state FROM @delivery_state_ddl;
EXECUTE add_delivery_state;
DEALLOCATE PREPARE add_delivery_state;

DROP TRIGGER IF EXISTS trg_reservation_chevauchement;
DELIMITER //
CREATE TRIGGER trg_reservation_chevauchement
BEFORE INSERT ON reservation
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
        FROM reservation
        WHERE annonce_id = NEW.annonce_id
          AND (
              (statut = 'en_attente' AND date_creation > DATE_SUB(NOW(), INTERVAL 24 HOUR))
              OR statut IN ('confirmee', 'en_cours')
          )
          AND NEW.date_debut <= date_fin
          AND NEW.date_fin >= date_debut
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Objet déjà réservé sur cette période';
    END IF;
END//
DELIMITER ;
