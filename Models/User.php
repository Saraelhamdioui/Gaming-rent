<?php

declare(strict_types=1);

final class User
{
    public function __construct(private PDO $db)
    {
    }

    // Rechercher un utilisateur par son adresse e-mail.
    public function findByEmail(string $email): ?array
    {
        $sql = 'SELECT * FROM utilisateur
                WHERE email = ?
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);

        return $stmt->fetch() ?: null;
    }

    public function findByVerifiedRecoveryEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM utilisateur
             WHERE email_recuperation = ?
               AND email_recuperation_verified_at IS NOT NULL
             LIMIT 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    // Rechercher un utilisateur par son surnom.
    public function findByNickname(string $surnom): ?array
    {
        $sql = 'SELECT id, surnom FROM utilisateur
                WHERE surnom = ?
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$surnom]);

        return $stmt->fetch() ?: null;
    }

    // Récupérer un utilisateur sans exposer son mot de passe.
    public function find(int $id): ?array
    {
        $sql = 'SELECT id, nom, prenom, surnom, email,
                       email_recuperation, email_recuperation_verified_at,
                       telephone, adresse, ville, role,
                       double_auth_active, date_inscription, actif
                FROM utilisateur
                WHERE id = ?';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    // Enregistrer un nouvel utilisateur.
    public function create(array $data): int
    {
        $sql = 'INSERT INTO utilisateur (
                    nom,
                    prenom,
                    surnom,
                    email,
                    mot_de_passe,
                    telephone,
                    adresse,
                    ville,
                    role,
                    double_auth_active
                ) VALUES (
                    :nom,
                    :prenom,
                    :surnom,
                    :email,
                    :password,
                    :telephone,
                    :adresse,
                    :ville,
                    :role,
                    :twofa
                )';

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':nom' => $data['nom'],
            ':prenom' => $data['prenom'],
            ':surnom' => $data['surnom'],
            ':email' => $data['email'],

            // Ne jamais stocker un mot de passe en clair.
            ':password' => password_hash(
                $data['mot_de_passe'],
                PASSWORD_DEFAULT
            ),

            ':telephone' => $data['telephone'] ?? null,
            ':adresse' => $data['adresse'] ?? null,
            ':ville' => $data['ville'] ?? null,
            ':role' => $data['role'] ?? 'client',

            // La 2FA est obligatoire pour tous les nouveaux comptes.
            ':twofa' => 1
        ]);

        return (int) $this->db->lastInsertId();
    }

    // Modifier uniquement les informations autorisées du profil.
    public function updateProfile(int $id, array $data): void
    {
        $allowed = [
            'nom',
            'prenom',
            'surnom',
            'telephone',
            'adresse',
            'ville'
        ];

        $sets = [];
        $values = [];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $sets[] = "$field = ?";
                $values[] = $data[$field];
            }
        }

        if (empty($sets)) {
            throw new InvalidArgumentException('Aucune donnée à modifier.');
        }

        $values[] = $id;

        $sql = 'UPDATE utilisateur SET '
             . implode(', ', $sets)
             . ' WHERE id = ?';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($values);
    }
}
