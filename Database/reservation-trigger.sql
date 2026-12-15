-- À exécuter uniquement après availability-time-upgrade.sql si le trigger n'existe pas.
-- Le schema.sql du projet contient déjà ce trigger : ne pas exécuter ce fichier dans ce cas.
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
            SET MESSAGE_TEXT = 'Objet déjà réservé sur cette période';
    END IF;
END//
DELIMITER ;
