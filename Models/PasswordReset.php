<?php
declare(strict_types=1);

final class PasswordReset
{
    public function __construct(private PDO $db) {}

    // Le verrou sur l'utilisateur sérialise les changements de mot de passe.
    private function lockUser(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT mot_de_passe FROM utilisateur WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();
        return is_string($hash) ? $hash : null;
    }

    public function issue(int $id): string
    {
        $token = bin2hex(random_bytes(32));
        $this->db->beginTransaction();
        try {
            if ($this->lockUser($id) === null) {
                throw new RuntimeException('Compte indisponible.');
            }
            $stmt = $this->db->prepare('INSERT INTO password_reset (utilisateur_id, token_hash, expire_le) VALUES (?, ?, TIMESTAMPADD(MINUTE, 15, NOW())) ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expire_le = VALUES(expire_le)');
            $stmt->execute([$id, hash('sha256', $token)]);
            $this->db->commit();
            return $token;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function invalidate(string $token): void
    {
        $this->db->prepare('DELETE FROM password_reset WHERE token_hash = ?')->execute([hash('sha256', $token)]);
    }

    private function replacePassword(int $id, string $password): void
    {
        $this->db->prepare('UPDATE utilisateur SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
        $this->db->prepare('DELETE FROM password_reset WHERE utilisateur_id = ?')->execute([$id]);
        $this->db->prepare('UPDATE code_2fa SET utilise = 1 WHERE utilisateur_id = ? AND utilise = 0')->execute([$id]);
    }

    public function reset(string $token, string $password): bool
    {
        $hash = hash('sha256', $token);
        $stmt = $this->db->prepare('SELECT utilisateur_id FROM password_reset WHERE token_hash = ? AND expire_le > NOW()');
        $stmt->execute([$hash]);
        $id = $stmt->fetchColumn();
        if ($id === false) return false;

        $this->db->beginTransaction();
        try {
            $userHash = $this->lockUser((int) $id);
            $stmt = $this->db->prepare('DELETE FROM password_reset WHERE utilisateur_id = ? AND token_hash = ? AND expire_le > NOW()');
            $stmt->execute([(int) $id, $hash]);
            if ($userHash === null || $stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            $this->replacePassword((int) $id, $password);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function change(int $id, string $old, string $new): bool
    {
        $this->db->beginTransaction();
        try {
            $hash = $this->lockUser($id);
            if ($hash === null || !password_verify($old, $hash)) {
                $this->db->rollBack();
                return false;
            }
            $this->replacePassword($id, $new);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
