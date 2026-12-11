<?php
declare(strict_types=1);

final class RecoveryEmail
{
    public function __construct(private PDO $db)
    {
    }

    public function issue(int $userId, string $email): string
    {
        $this->db->beginTransaction();
        try {
            $this->db->exec('DELETE FROM email_recovery_verification WHERE expire_le <= NOW()');
            $stmt = $this->db->prepare('SELECT email FROM utilisateur WHERE id = ? FOR UPDATE');
            $stmt->execute([$userId]);
            $primaryEmail = $stmt->fetchColumn();
            if (!is_string($primaryEmail)) {
                throw new RuntimeException('Utilisateur introuvable.');
            }
            if (strcasecmp($primaryEmail, $email) === 0) {
                throw new InvalidArgumentException('L’adresse de récupération doit être différente de l’adresse du compte.');
            }

            $stmt = $this->db->prepare(
                'SELECT id FROM utilisateur
                 WHERE id <> ? AND (email = ? OR email_recuperation = ?)
                 LIMIT 1'
            );
            $stmt->execute([$userId, $email, $email]);
            if ($stmt->fetchColumn()) {
                throw new InvalidArgumentException('Cette adresse e-mail est déjà associée à un compte.');
            }

            $stmt = $this->db->prepare(
                'SELECT utilisateur_id FROM email_recovery_verification
                 WHERE email = ? AND utilisateur_id <> ?
                 LIMIT 1'
            );
            $stmt->execute([$email, $userId]);
            if ($stmt->fetchColumn()) {
                throw new InvalidArgumentException('Cette adresse e-mail est déjà en cours de vérification.');
            }

            $token = bin2hex(random_bytes(32));
            $stmt = $this->db->prepare(
                'INSERT INTO email_recovery_verification (utilisateur_id, email, token_hash, expire_le)
                 VALUES (?, ?, ?, TIMESTAMPADD(HOUR, 24, NOW()))
                 ON DUPLICATE KEY UPDATE email = VALUES(email), token_hash = VALUES(token_hash), expire_le = VALUES(expire_le)'
            );
            $stmt->execute([$userId, $email, hash('sha256', $token)]);
            $this->db->commit();
            return $token;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function verify(string $token): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT utilisateur_id, email FROM email_recovery_verification
                 WHERE token_hash = ? AND expire_le > NOW()
                 FOR UPDATE'
            );
            $stmt->execute([hash('sha256', $token)]);
            $verification = $stmt->fetch();
            if (!$verification) {
                $this->db->commit();
                return false;
            }

            $stmt = $this->db->prepare(
                'SELECT id FROM utilisateur
                 WHERE (email = ? OR email_recuperation = ?) AND id <> ?
                 LIMIT 1'
            );
            $stmt->execute([
                $verification['email'],
                $verification['email'],
                $verification['utilisateur_id'],
            ]);
            if ($stmt->fetchColumn()) {
                $this->db->prepare('DELETE FROM email_recovery_verification WHERE utilisateur_id = ?')
                    ->execute([$verification['utilisateur_id']]);
                $this->db->commit();
                return false;
            }

            $stmt = $this->db->prepare(
                'UPDATE utilisateur
                 SET email_recuperation = ?, email_recuperation_verified_at = NOW()
                 WHERE id = ?'
            );
            $stmt->execute([$verification['email'], $verification['utilisateur_id']]);
            $this->db->prepare('DELETE FROM email_recovery_verification WHERE utilisateur_id = ?')
                ->execute([$verification['utilisateur_id']]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function invalidate(string $token): void
    {
        $this->db->prepare('DELETE FROM email_recovery_verification WHERE token_hash = ?')
            ->execute([hash('sha256', $token)]);
    }

    public function pendingForUser(int $userId): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT email FROM email_recovery_verification
             WHERE utilisateur_id = ? AND expire_le > NOW()
             LIMIT 1'
        );
        $stmt->execute([$userId]);
        $email = $stmt->fetchColumn();
        return is_string($email) ? $email : null;
    }
}
