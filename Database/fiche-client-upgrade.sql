-- Bases existantes : remplace uniquement la vue, aucune donnée n'est modifiée.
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
