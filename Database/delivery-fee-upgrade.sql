-- Existing databases only; new installations get these fields from schema.sql.
SET @has_listing_delivery_fee = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'annonce'
      AND COLUMN_NAME = 'frais_livraison'
);
SET @listing_delivery_fee_ddl = IF(
    @has_listing_delivery_fee = 0,
    'ALTER TABLE annonce ADD COLUMN frais_livraison DECIMAL(8,2) NOT NULL DEFAULT 0',
    'SELECT 1'
);
PREPARE add_listing_delivery_fee FROM @listing_delivery_fee_ddl;
EXECUTE add_listing_delivery_fee;
DEALLOCATE PREPARE add_listing_delivery_fee;

SET @has_reservation_delivery_fee = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reservation'
      AND COLUMN_NAME = 'frais_livraison'
);
SET @reservation_delivery_fee_ddl = IF(
    @has_reservation_delivery_fee = 0,
    'ALTER TABLE reservation ADD COLUMN frais_livraison DECIMAL(8,2) NOT NULL DEFAULT 0',
    'SELECT 1'
);
PREPARE add_reservation_delivery_fee FROM @reservation_delivery_fee_ddl;
EXECUTE add_reservation_delivery_fee;
DEALLOCATE PREPARE add_reservation_delivery_fee;

CREATE OR REPLACE VIEW vue_annonces_recherche AS
SELECT a.id AS annonce_id, o.nom AS objet, o.photo, c.nom AS categorie,
       a.prix_jour, a.frais_livraison, a.ville, a.latitude, a.longitude,
       a.date_disponibilite, a.date_fin_disponibilite,
       a.date_creation,
       p.surnom AS surnom_partenaire,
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
WHERE a.statut = 'active';
