<?php
declare(strict_types=1);

final class User
{
    public function __construct(private PDO $db) {}

    public function findByEmail(string $email): ?array
    {
        $s = $this->db->prepare('SELECT * FROM utilisateur WHERE email = ? LIMIT 1');
        $s->execute([$email]);
        return $s->fetch() ?: null;
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT id, nom, prenom, surnom, email, telephone, adresse, ville, role, double_auth_active, date_inscription FROM utilisateur WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $s = $this->db->prepare(
            'INSERT INTO utilisateur (nom, prenom, surnom, email, mot_de_passe, telephone, adresse, ville, role, double_auth_active)
             VALUES (:nom,:prenom,:surnom,:email,:password,:telephone,:adresse,:ville,:role,:twofa)'
        );
        $s->execute([
            ':nom'=>$d['nom'], ':prenom'=>$d['prenom'], ':surnom'=>$d['surnom'],
            ':email'=>$d['email'], ':password'=>password_hash($d['mot_de_passe'], PASSWORD_DEFAULT),
            ':telephone'=>$d['telephone'] ?? null, ':adresse'=>$d['adresse'] ?? null,
            ':ville'=>$d['ville'] ?? null, ':role'=>$d['role'] ?? 'client',
            ':twofa'=>array_key_exists('double_auth_active', $d) ? (int)(bool)$d['double_auth_active'] : 1
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateProfile(int $id, array $d): void
    {
        $allowed = ['nom','prenom','surnom','telephone','adresse','ville'];
        $sets = []; $values = [];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $d)) { $sets[] = "{$key} = ?"; $values[] = $d[$key]; }
        }
        if (!$sets) Response::error('Aucune donnée à modifier.', 422);
        $values[] = $id;
        $s = $this->db->prepare('UPDATE utilisateur SET '.implode(', ', $sets).' WHERE id = ?');
        $s->execute($values);
    }
}
