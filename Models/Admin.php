<?php
declare(strict_types=1);

final class Admin
{
    public function __construct(private PDO $db)
    {
    }

    public function statistics(): array
    {
        return $this->db->query(
            'SELECT (SELECT COUNT(*) FROM utilisateur) AS `Utilisateurs`,
                    (SELECT COUNT(*) FROM annonce) AS `Annonces`,
                    (SELECT COUNT(*) FROM reservation) AS `Réservations`,
                    (SELECT COUNT(*) FROM evaluation) AS `Avis`,
                    (SELECT COUNT(*) FROM reclamation) AS `Réclamations`'
        )->fetch();
    }

    // Données du tableau de bord : agrégats réels, aucune valeur simulée.
    public function dashboard(int $months): array
    {
        $start = (new DateTimeImmutable('first day of this month'))->modify('-' . ($months - 1) . ' months');
        $series = [];
        foreach (['reservation' => 'date_creation', 'utilisateur' => 'date_inscription'] as $table => $column) {
            $stmt = $this->db->prepare("SELECT DATE_FORMAT($column, '%Y-%m') m, COUNT(*) FROM $table WHERE $column >= ? GROUP BY m");
            $stmt->execute([$start->format('Y-m-d')]);
            $found = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            for ($i = 0; $i < $months; $i++) {
                $month = $start->modify("+$i months");
                $series[$table][$month->format('m/y')] = (int) ($found[$month->format('Y-m')] ?? 0);
            }
        }
        return [
            'series' => $series,
            'statuts' => $this->db->query('SELECT statut, COUNT(*) FROM reservation GROUP BY statut ORDER BY COUNT(*) DESC')->fetchAll(PDO::FETCH_KEY_PAIR),
            'volume' => (float) $this->db->query("SELECT COALESCE(SUM(prix_total), 0) FROM reservation WHERE statut IN ('confirmee','en_cours','terminee')")->fetchColumn(),
            'ouvertes' => (int) $this->db->query("SELECT COUNT(*) FROM reclamation WHERE statut IN ('ouverte','en_cours')")->fetchColumn(),
        ];
    }

    public function users(): array
    {
        return $this->db->query(
            'SELECT id, nom, prenom, surnom, email, telephone, ville, role, actif, date_inscription
             FROM utilisateur ORDER BY id DESC'
        )->fetchAll();
    }

    public function updateUser(int $id, array $data): void
    {
        $values = [];
        foreach (['nom' => 80, 'prenom' => 80, 'surnom' => 50] as $field => $max) {
            if (!Validator::text($data[$field] ?? null, 1, $max)) {
                throw new InvalidArgumentException("Champ invalide : $field.");
            }
            $values[] = trim($data[$field]);
        }
        if (ContactPrivacy::containsContactDetails($values[2])) {
            throw new InvalidArgumentException('Le surnom ne doit pas contenir de coordonnées.');
        }
        foreach (['telephone' => 20, 'ville' => 80] as $field => $max) {
            $value = is_string($data[$field] ?? null) ? trim($data[$field]) : '';
            if (mb_strlen($value) > $max) {
                throw new InvalidArgumentException("Champ trop long : $field.");
            }
            $values[] = $value === '' ? null : $value;
        }
        $this->unique(fn() => $this->db->prepare(
            'UPDATE utilisateur SET nom = ?, prenom = ?, surnom = ?, telephone = ?, ville = ? WHERE id = ?'
        )->execute([...$values, $id]), 'Ce surnom est déjà utilisé.');
    }

    // Les comptes administrateurs ne se désactivent pas depuis l'interface.
    public function setActive(int $userId, bool $active): void
    {
        $this->db->prepare("UPDATE utilisateur SET actif = ? WHERE id = ? AND role <> 'admin'")
            ->execute([(int) $active, $userId]);
    }

    public function categories(): array
    {
        return $this->db->query(
            'SELECT c.id, c.nom, c.actif, COUNT(o.id) AS objets
             FROM categorie c LEFT JOIN objet o ON o.categorie_id = c.id
             GROUP BY c.id, c.nom, c.actif ORDER BY c.nom'
        )->fetchAll();
    }

    public function saveCategory(?int $id, string $name, bool $active): void
    {
        if (!Validator::text($name, 2, 80)) {
            throw new InvalidArgumentException('Nom de catégorie invalide (2 à 80 caractères).');
        }
        $this->unique(function () use ($id, $name, $active): void {
            if ($id === null) {
                $this->db->prepare('INSERT INTO categorie (nom) VALUES (?)')->execute([trim($name)]);
                return;
            }
            $this->db->prepare('UPDATE categorie SET nom = ?, actif = ? WHERE id = ?')
                ->execute([trim($name), (int) $active, $id]);
        }, 'Cette catégorie existe déjà.');
    }

    public function deleteCategory(int $id): void
    {
        $used = $this->db->prepare('SELECT 1 FROM objet WHERE categorie_id = ? LIMIT 1');
        $used->execute([$id]);
        if ($used->fetchColumn() !== false) {
            throw new InvalidArgumentException('Catégorie utilisée par des objets : désactivez-la plutôt.');
        }
        $this->db->prepare('DELETE FROM categorie WHERE id = ?')->execute([$id]);
    }

    public function announcements(): array
    {
        return $this->db->query(
            'SELECT a.id, o.nom AS objet, o.description, p.surnom AS partenaire, a.ville, a.prix_jour, a.statut, a.bloquee
             FROM annonce a JOIN objet o ON o.id = a.objet_id JOIN utilisateur p ON p.id = o.partenaire_id
             ORDER BY a.id DESC'
        )->fetchAll();
    }

    public function setBlocked(int $id, bool $blocked): void
    {
        $sql = $blocked
            ? "UPDATE annonce SET bloquee = TRUE, statut = 'archivee' WHERE id = ?"
            : 'UPDATE annonce SET bloquee = FALSE WHERE id = ?';
        $this->db->prepare($sql)->execute([$id]);
    }

    public function reservations(): array
    {
        return $this->db->query(
            'SELECT r.id, o.nom AS objet, c.surnom AS client, c.email AS client_email, p.surnom AS partenaire,
                    p.email AS partenaire_email, r.date_debut, r.date_fin, r.prix_total, r.statut,
                    r.livraison, r.adresse_livraison
             FROM reservation r
             JOIN annonce a ON a.id = r.annonce_id JOIN objet o ON o.id = a.objet_id
             JOIN utilisateur c ON c.id = r.client_id JOIN utilisateur p ON p.id = o.partenaire_id
             ORDER BY r.id DESC LIMIT 200'
        )->fetchAll();
    }

    private function unique(callable $write, string $message): void
    {
        try {
            $write();
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                throw new InvalidArgumentException($message);
            }
            throw $error;
        }
    }
}
