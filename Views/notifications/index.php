<?php
declare(strict_types=1);
require_once __DIR__ . '/../partials/page.php';

$user = Auth::requireRole(['client', 'partenaire']);
$db = Database::connection();
$notifications = new Notification($db);
Notification::safeSyncEvaluationReminders($db);
$categories = $user['role'] === 'client' ? (new Categorie($db))->all() : [];
$userId = (int) $user['id'];
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'read' && $id > 0) {
        $notifications->markRead($userId, $id);
    } elseif ($action === 'read_all') {
        $notifications->markRead($userId);
    } elseif ($action === 'unsubscribe' && $user['role'] === 'client' && $id > 0) {
        $notifications->unsubscribe($userId, $id);
    } elseif ($action === 'subscribe' && $user['role'] === 'client') {
        $categoryId = (int) ($_POST['categorie_id'] ?? 0) ?: null;
        $city = is_string($_POST['ville'] ?? null) ? trim($_POST['ville']) : '';
        if (mb_strlen($city) > 80
            || ($categoryId !== null && !in_array($categoryId, array_map('intval', array_column($categories, 'id')), true))
            || ($city !== '' && !Ville::exists($city))) {
            $error = 'Préférence invalide.';
        } else {
            $notifications->subscribe($userId, $categoryId, $city === '' ? null : $city);
        }
    } elseif (in_array($action, ['read', 'unsubscribe'], true) && $id < 1) {
        $error = 'Notification ou abonnement invalide.';
    } else {
        $error = 'Action de notification invalide.';
    }

    if ($error === null) {
        redirectDone('notifications');
    }
}
$history = $notifications->history($userId);
$baseUrl = baseUrl();

pageStart('Mes notifications', $user);
flash($error);
?>
<section class="space-section notification-page-title">
    <p class="space-eyebrow">CENTRE DE NOTIFICATIONS</p>
    <h1>Mes notifications</h1>
</section>
<?php if ($user['role'] === 'client'): ?>
    <section class="space-section notification-preferences">
        <div class="space-heading">
            <h2>Abonnements aux annonces</h2>
        </div>
        <p>Choisissez les annonces qui vous intéressent : par catégorie, par ville ou toutes les annonces.</p>
        <form method="post" class="page-inline">
            <?= csrfField() ?><input type="hidden" name="action" value="subscribe">
            <label>Catégorie
                <select name="categorie_id">
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>"><?= e($category['nom']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Ville
                <select name="ville">
                    <option value="">Toutes</option>
                    <?php foreach (Ville::names() as $cityName): ?>
                        <option value="<?= e($cityName) ?>"><?= e($cityName) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="page-btn">S’abonner</button>
        </form>
        <table class="page-table">
            <?php foreach ($notifications->subscriptions($userId) as $row): ?>
                <tr>
                    <td><?= e($row['categorie'] ?? 'Toutes les catégories') ?> · <?= e($row['ville'] ?? 'Toutes les villes') ?></td>
                    <td><form method="post" data-confirm="Se désabonner ?">
                        <?= csrfField() ?><input type="hidden" name="action" value="unsubscribe"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <button class="page-btn is-danger">Se désabonner</button>
                    </form></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </section>
<?php endif; ?>
<section class="space-section">
    <div class="space-heading">
        <div>
            <h2>Historique des notifications</h2>
            <p>Les annonces, réservations et évaluations apparaissent ici.</p>
        </div>
        <?php if ($history !== []): ?>
            <form method="post">
                <?= csrfField() ?><input type="hidden" name="action" value="read_all">
                <button class="page-btn">Tout marquer comme lu</button>
            </form>
        <?php endif; ?>
    </div>
    <?php if ($history === []): ?>
        <div class="space-empty">Aucune notification pour le moment.</div>
    <?php else: ?>
        <table class="page-table notification-history-table">
            <tbody>
            <?php foreach ($history as $row): ?>
                <?php $presentation = $notifications->presentation($row, $baseUrl, $user['role']); ?>
                <tr>
                    <td class="notification-message">
                        <?php if (!$row['lue']): ?><strong>Non lue · </strong><?php endif; ?>
                        <?php if ($presentation['evaluation_done']): ?>
                            <span class="notification-evaluation-done"><?= e($presentation['text']) ?></span>
                        <?php else: ?>
                            <a href="<?= e($presentation['href']) ?>"><?= e($presentation['text']) ?></a>
                        <?php endif; ?>
                    </td>
                    <td><?= e(date('d/m/Y H:i', strtotime($row['date_envoi']))) ?></td>
                    <td><?php if (!$row['lue']): ?><form method="post">
                        <?= csrfField() ?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <button class="page-btn">Marquer comme lue</button>
                    </form><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php pageEnd();
