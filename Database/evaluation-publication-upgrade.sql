-- Migration idempotente pour les bases existantes.
USE gamingrent;

SET @has_evaluation_hidden = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'evaluation'
      AND COLUMN_NAME = 'masque'
);
SET @evaluation_hidden_ddl = IF(
    @has_evaluation_hidden = 0,
    'ALTER TABLE evaluation ADD COLUMN masque BOOLEAN NOT NULL DEFAULT FALSE',
    'SELECT 1'
);
PREPARE add_evaluation_hidden FROM @evaluation_hidden_ddl;
EXECUTE add_evaluation_hidden;
DEALLOCATE PREPARE add_evaluation_hidden;

SET @has_evaluation_visible = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'evaluation'
      AND COLUMN_NAME = 'visible'
);
SET @evaluation_visible_ddl = IF(
    @has_evaluation_visible = 0,
    'ALTER TABLE evaluation ADD COLUMN visible BOOLEAN NOT NULL DEFAULT FALSE',
    'SELECT 1'
);
PREPARE add_evaluation_visible FROM @evaluation_visible_ddl;
EXECUTE add_evaluation_visible;
DEALLOCATE PREPARE add_evaluation_visible;

UPDATE evaluation e
JOIN reservation r ON r.id = e.reservation_id
JOIN (
    SELECT e.reservation_id,
           MAX(e.auteur_id = r.client_id) AND MAX(e.auteur_id = o.partenaire_id) AS complet
    FROM evaluation e
    JOIN reservation r ON r.id = e.reservation_id
    JOIN annonce a ON a.id = r.annonce_id
    JOIN objet o ON o.id = a.objet_id
    GROUP BY e.reservation_id
) x ON x.reservation_id = e.reservation_id
SET e.visible = TRUE
WHERE e.visible = FALSE
  AND e.masque = FALSE
  AND (x.complet OR r.date_fin <= CURDATE() - INTERVAL 7 DAY);
