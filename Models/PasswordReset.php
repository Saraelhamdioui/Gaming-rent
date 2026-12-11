<?php
declare(strict_types=1);
//PasswordReset.php crée un token sécurisé, stocke son hash et définit une expiration de 15 minutes.
final class PasswordReset
{
    // Initialise le modèle avec la connexion PDO à la base de données.
    public function __construct(private PDO $db) {}

    // Verrouille temporairement la ligne de l'utilisateur dans la base.
    // Ce verrou évite que plusieurs opérations modifient simultanément
    // le mot de passe du même utilisateur.
    private function lockUser(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT mot_de_passe FROM utilisateur WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();
        return is_string($hash) ? $hash : null;
    }

    // Génère un token aléatoire sécurisé pour la récupération du mot de passe.
    // Stocke uniquement le hash du token dans la base de données.
    // Le token est valable pendant 15 minutes.
    // Utilise une transaction pour garantir la cohérence des données.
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

    // Invalide un token de récupération en supprimant son hash
    // de la table password_reset.
    public function invalidate(string $token): void
    {
        $this->db->prepare('DELETE FROM password_reset WHERE token_hash = ?')->execute([hash('sha256', $token)]);
    }


    // Enregistre le nouveau mot de passe sous forme de hash sécurisé.
    // Supprime les anciens tokens de récupération.
   // Invalide les codes 2FA encore inutilisés de l'utilisateur.
    private function replacePassword(int $id, string $password): void
    {
        $this->db->prepare('UPDATE utilisateur SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
        $this->db->prepare('DELETE FROM password_reset WHERE utilisateur_id = ?')->execute([$id]);
        $this->db->prepare('UPDATE code_2fa SET utilise = 1 WHERE utilisateur_id = ? AND utilise = 0')->execute([$id]);
    }

    // Vérifie le token de récupération et sa date d'expiration.
    // Verrouille le compte pour éviter les modifications simultanées.
    // Supprime le token utilisé et enregistre le nouveau mot de passe.
    // Retourne true si la réinitialisation réussit, sinon false.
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
    
    // Permet à un utilisateur connecté de changer son mot de passe.
    // Vérifie d'abord son ancien mot de passe.
    // Si celui-ci est correct, enregistre le nouveau mot de passe.
    // Utilise une transaction pour sécuriser l'opération.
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
