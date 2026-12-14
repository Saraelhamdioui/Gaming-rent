<?php
declare(strict_types=1);

final class FicheClient
{
    public function __construct(private PDO $db)
    {
    }

    // Le client lui-même, ou un partenaire lié à lui par une réservation ou une conversation.
    public function canBeViewedBy(int $clientId, int $viewerId, string $viewerRole): bool
    {
        if ($viewerRole === 'client') {
            return $viewerId === $clientId;
        }
        if ($viewerRole !== 'partenaire') {
            return false;
        }

        $stmt = $this->db->prepare(
            'SELECT EXISTS (
                        SELECT 1 FROM reservation r
                        JOIN annonce a ON a.id = r.annonce_id
                        JOIN objet o ON o.id = a.objet_id
                        WHERE r.client_id = ? AND o.partenaire_id = ?)
                 OR EXISTS (
                        SELECT 1 FROM messagerie_conversation
                        WHERE client_id = ? AND partenaire_id = ?)'
        );
        $stmt->execute([$clientId, $viewerId, $clientId, $viewerId]);
        return (bool) $stmt->fetchColumn();
    }

    public function find(int $clientId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT surnom, note_moyenne, nombre_avis, nombre_objets_loues
             FROM vue_fiche_client WHERE id = ?'
        );
        $stmt->execute([$clientId]);
        return $stmt->fetch() ?: null;
    }

    public function publishedReviews(int $clientId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.surnom AS auteur, o.nom AS objet, e.note, e.commentaire, e.date_soumission
             FROM evaluation e
             JOIN reservation r ON r.id = e.reservation_id
             JOIN annonce a ON a.id = r.annonce_id
             JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur u ON u.id = e.auteur_id
             WHERE r.client_id = ? AND e.cible = 'client' AND e.visible = TRUE
             ORDER BY e.date_soumission DESC, e.id DESC"
        );
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }
}
