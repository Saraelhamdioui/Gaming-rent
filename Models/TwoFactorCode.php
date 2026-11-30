<?php
declare(strict_types=1);

final class TwoFactorCode
{
    public function __construct(private PDO $db) {}

    // Sérialiser les émissions par utilisateur et invalider les anciens codes.
    public function issue(int $userId, string $code, string $fingerprint): int
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT mot_de_passe FROM utilisateur WHERE id = ? FOR UPDATE');
            $lock->execute([$userId]);
            $hash = $lock->fetchColumn();
            if (!is_string($hash) || !hash_equals($fingerprint, hash('sha256', $hash))) {
                throw new RuntimeException('Utilisateur introuvable.');
            }
            $this->db->prepare('UPDATE code_2fa SET utilise = 1 WHERE utilisateur_id = ? AND utilise = 0')->execute([$userId]);
            $stmt = $this->db->prepare('INSERT INTO code_2fa (utilisateur_id, code_hash, date_expiration) VALUES (?, ?, TIMESTAMPADD(MINUTE, ?, NOW()))');
            $stmt->execute([$userId, password_hash($code, PASSWORD_DEFAULT), TWO_FA_MINUTES]);
            $id = (int) $this->db->lastInsertId();
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // La consommation conditionnelle empêche la réutilisation du même code.
    public function consume(int $userId, int $id, string $code): bool
    {
        $stmt = $this->db->prepare('SELECT code_hash FROM code_2fa WHERE id = ? AND utilisateur_id = ? AND utilise = 0 AND date_expiration > NOW()');
        $stmt->execute([$id, $userId]);
        $hash = $stmt->fetchColumn();
        if (!is_string($hash) || !password_verify($code, $hash)) {
            return false;
        }
        $stmt = $this->db->prepare('UPDATE code_2fa SET utilise = 1 WHERE id = ? AND utilisateur_id = ? AND utilise = 0 AND date_expiration > NOW()');
        $stmt->execute([$id, $userId]);
        return $stmt->rowCount() === 1;
    }

    public function invalidate(int $id): void
    {
        $this->db->prepare('UPDATE code_2fa SET utilise = 1 WHERE id = ?')->execute([$id]);
    }
}
