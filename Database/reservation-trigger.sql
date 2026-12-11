-- À exécuter uniquement si le trigger anti-chevauchement n'existe pas déjà.
-- Le schema.sql du projet contient déjà ce trigger : ne pas exécuter ce fichier dans ce cas.
DELIMITER //
CREATE TRIGGER trg_reservation_chevauchement
BEFORE INSERT ON reservation
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM reservation
        WHERE annonce_id = NEW.annonce_id
          AND statut IN ('en_attente', 'confirmee', 'en_cours')
          AND NEW.date_debut <= date_fin
          AND NEW.date_fin >= date_debut
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Objet déjà réservé sur cette période';
    END IF;
END//
DELIMITER ;
