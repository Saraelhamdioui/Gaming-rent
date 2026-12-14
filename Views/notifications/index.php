<?php
declare(strict_types=1);
require_once __DIR__ . '/../partials/page.php';

$user = Auth::requireRole(['client']);
$db = Database::connection();
$notifications = new Notification($db);
$categories = (new Categorie($db))->all();
$userId = (int) $user['id'];
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $category = (int) ($_POST['categorie_id'] ?? 0) ?: null;
    $city = is_string($_POST['ville'] ?? null) ? trim($_POST['ville']) : '';
    if ($action === 'subscribe' && (mb_strlen($city) > 80
        || ($category !== null && !in_array($category, array_map('intval', array_column($categories, 'id')), true)))) {
        $error = 'Préférence invalide.';
    } else {
        match ($action) {
            'subscribe' => $notifications->subscribe($userId, $category, $city === '' ? null : $city),
            'unsubscribe' => $notifications->unsubscribe($userId, $id),
            'read' => $notifications->markRead($userId, $id),
            'read_all' => $notifications->markRead($userId),
            default => null,
        };
        redirectDone('notifications');
    }
}
$history = $notifications->history($userId);

pageStart('Notifications', $user);
flash($error);
?>
<section class="space-section">
    <h2>Mes abonnements</h2>
    <form method="post" class="page-inline">
        <?= csrfField() ?><input type="hidden" name="action" value="subscribe">
        <label>Catégorie
            <select name="categorie_id">
                <option value="">Toutes</option>
                <?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>"><?= e($category['nom']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Ville <input name="ville" maxlength="80" placeholder="Toutes"></label>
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
<section class="space-section">
    <h2>Historique</h2>
    <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="read_all"><button class="page-btn">Tout marquer comme lu</button></form>
    <?php if ($history === []): ?><div class="space-empty">Aucune notification.</div><?php endif; ?>
    <table class="page-table">
        <?php foreach ($history as $row): ?>
            <tr>
                <td><?= $row['lue'] ? '' : '<strong>Non lue</strong> · ' ?><?= $row['type'] === 'ajout' ? 'Nouvelle annonce' : 'Annonce modifiée' ?> :
                    <a href="<?= baseUrl() ?>/annonces?q=<?= rawurlencode($row['objet']) ?>"><?= e($row['objet']) ?></a></td>
                <td><?= date('d/m/Y H:i', strtotime($row['date_envoi'])) ?></td>
                <td><?php if (!$row['lue']): ?><form method="post">
                    <?= csrfField() ?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <button class="page-btn">Marquer comme lue</button>
                </form><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>
<?php pageEnd();
