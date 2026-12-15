-- Migration idempotente pour enregistrer les reductions Premium.
USE gamingrent;

SET @has_premium_duration = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'annonce'
      AND COLUMN_NAME = 'premium_duree'
);
SET @premium_duration_ddl = IF(
    @has_premium_duration = 0,
    'ALTER TABLE annonce ADD COLUMN premium_duree SMALLINT NULL AFTER premium_fin',
    'SELECT 1'
);
PREPARE add_premium_duration FROM @premium_duration_ddl;
EXECUTE add_premium_duration;
DEALLOCATE PREPARE add_premium_duration;

UPDATE annonce
SET premium_duree = DATEDIFF(premium_fin, premium_debut) + 1
WHERE premium_duree IS NULL
  AND premium_debut IS NOT NULL
  AND premium_fin IS NOT NULL
  AND DATEDIFF(premium_fin, premium_debut) + 1 IN (7, 15, 30);

SET @has_applied_daily_price = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reservation'
      AND COLUMN_NAME = 'prix_jour_applique'
);
SET @applied_daily_price_ddl = IF(
    @has_applied_daily_price = 0,
    'ALTER TABLE reservation ADD COLUMN prix_jour_applique DECIMAL(8,2) NOT NULL DEFAULT 0',
    'SELECT 1'
);
PREPARE add_applied_daily_price FROM @applied_daily_price_ddl;
EXECUTE add_applied_daily_price;
DEALLOCATE PREPARE add_applied_daily_price;

UPDATE reservation r
JOIN annonce a ON a.id = r.annonce_id
SET r.prix_jour_applique = a.prix_jour
WHERE r.prix_jour_applique = 0;

SET @has_reservation_discount = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reservation'
      AND COLUMN_NAME = 'remise_pourcentage'
);
SET @reservation_discount_ddl = IF(
    @has_reservation_discount = 0,
    'ALTER TABLE reservation ADD COLUMN remise_pourcentage DECIMAL(5,2) NOT NULL DEFAULT 0',
    'SELECT 1'
);
PREPARE add_reservation_discount FROM @reservation_discount_ddl;
EXECUTE add_reservation_discount;
DEALLOCATE PREPARE add_reservation_discount;

CREATE OR REPLACE VIEW vue_annonces_recherche AS
SELECT a.id AS annonce_id, o.nom AS nom, o.nom AS objet, o.description, o.categorie_id,
       o.photo, c.nom AS categorie,
       a.prix_jour, a.frais_livraison, a.ville, a.latitude, a.longitude,
       p.surnom AS surnom_partenaire,
       a.date_disponibilite, a.heure_disponibilite,
       a.date_fin_disponibilite, a.heure_fin_disponibilite,
       a.date_creation,
       (a.premium_debut IS NOT NULL AND a.premium_debut <= CURDATE()
        AND a.premium_fin >= CURDATE()) AS est_premium,
       a.premium_duree,
       CASE WHEN a.premium_debut <= CURDATE() AND a.premium_fin >= CURDATE()
            THEN CASE a.premium_duree WHEN 7 THEN 10 WHEN 15 THEN 15 WHEN 30 THEN 20 ELSE 0 END
            ELSE 0 END AS remise_pourcentage,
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
