<?php
declare(strict_types=1);
require_once __DIR__ . '/../partials/page.php';

$user = Auth::requireRole(['client', 'partenaire']);
$complaints = new Reclamation(Database::connection());
$userId = (int) $user['id'];
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    try {
        $complaints->create(
            $userId,
            (int) ($_POST['reservation_id'] ?? 0) ?: null,
            is_string($_POST['sujet'] ?? null) ? $_POST['sujet'] : '',
            is_string($_POST['message'] ?? null) ? $_POST['message'] : ''
        );
        redirectDone('reclamations');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    }
}

pageStart('Réclamations', $user);
flash($error);
?>
<section class="space-section">
    <h2>Nouvelle réclamation</h2>
    <form method="post" class="page-form">
        <?= csrfField() ?>
        <select name="reservation_id">
            <option value="">Sans réservation</option>
            <?php foreach ($complaints->reservationsFor($userId) as $row): ?>
                <option value="<?= (int) $row['id'] ?>">#<?= (int) $row['id'] ?> · <?= e($row['objet']) ?> · <?= e($row['date_debut']) ?></option>
            <?php endforeach; ?>
        </select>
        <input name="sujet" required minlength="3" maxlength="120" placeholder="Sujet">
        <textarea name="message" required minlength="10" maxlength="2000" rows="4" placeholder="Votre message"></textarea>
        <button class="page-btn">Envoyer</button>
    </form>
</section>
<section class="space-section">
    <h2>Mes réclamations</h2>
    <?php foreach ($complaints->forAuthor($userId) as $row): ?>
        <article>
            <strong><?= e($row['sujet']) ?></strong> · <?= Reclamation::STATUSES[$row['statut']] ?>
            <p><?= e($row['message']) ?></p>
            <?php if ($row['reponse']): ?><p><em>Réponse : <?= e($row['reponse']) ?></em></p><?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<?php pageEnd();
