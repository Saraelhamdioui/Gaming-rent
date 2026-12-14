<?php
declare(strict_types=1);
require_once __DIR__ . '/../partials/page.php';

// Le rôle est vérifié côté serveur avant toute lecture ou écriture.
$user = Auth::requireRole(['admin']);
$db = Database::connection();
$admin = new Admin($db);
$reviews = new Evaluation($db);
$complaints = new Reclamation($db);
$sections = [
    'statistiques' => 'Statistiques', 'utilisateurs' => 'Utilisateurs', 'categories' => 'Catégories',
    'annonces' => 'Annonces', 'reservations' => 'Réservations', 'avis' => 'Avis', 'reclamations' => 'Réclamations',
];
$section = $_GET['section'] ?? 'statistiques';
if (!isset($sections[$section])) {
    $section = 'statistiques';
}
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $text = static fn(string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    $id = (int) ($_POST['id'] ?? 0);
    try {
        match ($text('action')) {
            'user_update' => $admin->updateUser($id, $_POST),
            'user_active' => $admin->setActive($id, $text('valeur') === '1'),
            'category_add' => $admin->saveCategory(null, $text('nom'), true),
            'category_update' => $admin->saveCategory($id, $text('nom'), isset($_POST['actif'])),
            'category_delete' => $admin->deleteCategory($id),
            'annonce_block' => $admin->setBlocked($id, $text('valeur') === '1'),
            'review_hide' => $reviews->setHidden($id, $text('valeur') === '1'),
            'complaint' => $complaints->process($id, $text('statut'), $text('reponse')),
            'logout' => Auth::logout(),
            default => throw new InvalidArgumentException('Action inconnue.'),
        };
        redirectDone($text('action') === 'logout' ? 'connexion' : 'admin?section=' . $section);
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    }
}

// Bouton d'action protégé par CSRF, avec confirmation éventuelle.
function actionButton(string $action, int $id, string $label, string $value = '', ?string $confirm = null): void
{
    echo '<form method="post" class="page-inline">' . csrfField()
        . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="valeur" value="' . e($value) . '">'
        . '<button class="page-btn' . ($confirm ? ' is-danger" data-confirm="' . e($confirm) : '') . '">' . e($label) . '</button></form>';
}

pageStart('Administration', $user);
?>
<section class="space-section">
    <h1>Administration</h1>
    <nav class="page-nav">
        <?php foreach ($sections as $key => $label): ?><a class="page-btn" href="?section=<?= $key ?>"><?= $label ?></a><?php endforeach; ?>
        <a class="page-btn" href="<?= baseUrl() ?>/profil">Mon compte</a>
        <?php actionButton('logout', 0, 'Déconnexion'); ?>
    </nav>
    <?php flash($error); ?>
</section>
<section class="space-section page-scroll">
    <h2><?= $sections[$section] ?></h2>
    <?php require __DIR__ . '/' . $section . '.php'; ?>
</section>
<?php pageEnd();
