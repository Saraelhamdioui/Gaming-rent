<?php
declare(strict_types=1);

final class Evaluation
{
    public const PUBLICATION_DELAY_DAYS = 7;
    private const REMINDER_WINDOW_DAYS = 14;
    // La location est finie : clôturée, ou démarrée avec une date de fin dépassée.
    private const ENDED = "(r.statut = 'terminee' OR (r.statut = 'en_cours' AND TIMESTAMP(r.date_fin, COALESCE(r.heure_fin, '23:59:59')) <= NOW()))";

    public function __construct(private PDO $db)
    {
    }

    // Réservation vue par un de ses participants, avec ce qu'il peut évaluer.
    public function context(int $reservationId, int $userId, bool $lock = false): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.client_id, r.date_debut, r.date_fin, o.partenaire_id, o.nom AS objet,
                    cl.surnom AS client, p.surnom AS partenaire, ' . self::ENDED . ' AS terminee
             FROM reservation r
             JOIN annonce a ON a.id = r.annonce_id
             JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur cl ON cl.id = r.client_id
             JOIN utilisateur p ON p.id = o.partenaire_id
             WHERE r.id = ? AND (r.client_id = ? OR o.partenaire_id = ?)' . ($lock ? ' FOR UPDATE' : '')
        );
        $stmt->execute([$reservationId, $userId, $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['cibles'] = (int) $row['client_id'] === $userId
            ? ['objet', 'partenaire']
            : ['objet', 'client'];
        $done = $this->db->prepare('SELECT 1 FROM evaluation WHERE reservation_id = ? AND auteur_id = ? LIMIT 1');
        $done->execute([$reservationId, $userId]);
        $row['deja_evalue'] = $done->fetchColumn() !== false;
        return $row;
    }

    // $ratings : [cible => ['note' => ..., 'commentaire' => ...]].
    public function submit(int $reservationId, int $userId, array $ratings): void
    {
        $this->db->beginTransaction();
        try {
            $context = $this->context($reservationId, $userId, true);
            if ($context === null) {
                throw new InvalidArgumentException('Réservation introuvable.');
            }
            if (!$context['terminee']) {
                throw new InvalidArgumentException('L’évaluation est possible uniquement après la fin de la location.');
            }
            if ($context['deja_evalue']) {
                throw new InvalidArgumentException('Vous avez déjà évalué cette location.');
            }
            $insert = $this->db->prepare(
                'INSERT INTO evaluation (reservation_id, auteur_id, cible, note, commentaire) VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($context['cibles'] as $target) {
                [$note, $comment] = $this->validate($ratings[$target] ?? []);
                $insert->execute([$reservationId, $userId, $target, $note, $comment]);
            }
            Notification::safeEvaluationSubmitted($this->db, $reservationId, $userId);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
        $this->publishDue($reservationId);
    }

    // Publie si les deux parties ont évalué, ou une semaine après la fin de la location.
    public function publishDue(?int $reservationId = null): int
    {
        $filter = $reservationId === null ? '' : ' AND e.reservation_id = ' . $reservationId;
        return (int) $this->db->exec(
            "UPDATE evaluation e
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
             WHERE e.visible = FALSE AND e.masque = FALSE
               AND (x.complet OR r.date_fin <= CURDATE() - INTERVAL " . self::PUBLICATION_DELAY_DAYS . " DAY)"
            . $filter
        );
    }

    // Une ligne par participant d'une location récente qui n'a encore ni évalué ni été relancé.
    public function pendingReminders(): array
    {
        $rows = [];
        foreach (['r.client_id', 'o.partenaire_id'] as $participant) {
            $stmt = $this->db->query(
                "SELECT r.id AS reservation_id, u.id AS utilisateur_id, u.email, o.nom AS objet
                 FROM reservation r
                 JOIN annonce a ON a.id = r.annonce_id
                 JOIN objet o ON o.id = a.objet_id
                 JOIN utilisateur u ON u.id = $participant
                 WHERE " . self::ENDED . " AND u.actif = TRUE
                   AND r.date_fin < CURDATE()
                   AND r.date_fin >= CURDATE() - INTERVAL " . self::REMINDER_WINDOW_DAYS . " DAY
                   AND NOT EXISTS (SELECT 1 FROM evaluation e WHERE e.reservation_id = r.id AND e.auteur_id = u.id)
                   AND NOT EXISTS (SELECT 1 FROM rappel_avis x WHERE x.reservation_id = r.id AND x.utilisateur_id = u.id)"
            );
            array_push($rows, ...$stmt->fetchAll());
        }
        return $rows;
    }

    // Réserver l'envoi avant de l'effectuer évite deux rappels si le script tourne en double.
    public function claimReminder(int $reservationId, int $userId): bool
    {
        $stmt = $this->db->prepare('INSERT IGNORE INTO rappel_avis (reservation_id, utilisateur_id) VALUES (?, ?)');
        $stmt->execute([$reservationId, $userId]);
        return $stmt->rowCount() === 1;
    }

    public function releaseReminder(int $reservationId, int $userId): void
    {
        $this->db->prepare('DELETE FROM rappel_avis WHERE reservation_id = ? AND utilisateur_id = ?')
            ->execute([$reservationId, $userId]);
    }

    // Avis publiés sur l'objet d'une annonce et sur son partenaire.
    public function forAnnouncement(int $announcementId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.id AS objet_id, o.nom AS objet, p.id AS partenaire_id, p.surnom AS partenaire
             FROM annonce a JOIN objet o ON o.id = a.objet_id JOIN utilisateur p ON p.id = o.partenaire_id
             WHERE a.id = ?'
        );
        $stmt->execute([$announcementId]);
        $subject = $stmt->fetch();
        if (!$subject) {
            return null;
        }
        foreach (['objet' => ['o.id', 'objet_id'], 'partenaire' => ['o.partenaire_id', 'partenaire_id']] as $target => [$column, $key]) {
            $reviews = $this->db->prepare(
                "SELECT u.surnom AS auteur, e.note, e.commentaire, e.date_soumission
                 FROM evaluation e
                 JOIN reservation r ON r.id = e.reservation_id
                 JOIN annonce a ON a.id = r.annonce_id
                 JOIN objet o ON o.id = a.objet_id
                 JOIN utilisateur u ON u.id = e.auteur_id
                 WHERE $column = ? AND e.cible = '$target' AND e.visible = TRUE
                 ORDER BY e.date_soumission DESC, e.id DESC"
            );
            $reviews->execute([$subject[$key]]);
            $subject['avis_' . $target] = $reviews->fetchAll();
        }
        return $subject;
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT e.id, e.cible, e.note, e.commentaire, e.visible, e.masque, e.reservation_id, u.surnom AS auteur
             FROM evaluation e JOIN utilisateur u ON u.id = e.auteur_id ORDER BY e.id DESC LIMIT 200'
        )->fetchAll();
    }

    // Un avis masqué reste en base : il n'est ni republié ni ressaisissable.
    public function setHidden(int $id, bool $hidden): void
    {
        $this->db->prepare('UPDATE evaluation SET masque = ?, visible = FALSE WHERE id = ?')
            ->execute([(int) $hidden, $id]);
        if (!$hidden) {
            $this->publishDue();
        }
    }

    private function validate(array $rating): array
    {
        $note = filter_var($rating['note'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        if ($note === false) {
            throw new InvalidArgumentException('Chaque note doit être comprise entre 1 et 5.');
        }
        $comment = is_string($rating['commentaire'] ?? null) ? trim($rating['commentaire']) : '';
        if (mb_strlen($comment) > 1000) {
            throw new InvalidArgumentException('Le commentaire ne peut pas dépasser 1000 caractères.');
        }
        if (ContactPrivacy::containsContactDetails($comment)) {
            throw new InvalidArgumentException('Les commentaires ne doivent pas contenir de coordonnées.');
        }
        return [$note, $comment === '' ? null : $comment];
    }
}
