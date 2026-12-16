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

// Tracés des icônes Lucide (licence ISC), intégrés sans dépendance.
$icons = [
    'statistiques' => '<path d="M3 3v18h18M7 15l4-5 4 3 5-7"/>',
    'utilisateurs' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M16 4a4 4 0 0 1 0 8M22 21c0-3-1-5-4-6"/>',
    'categories' => '<path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/>',
    'annonces' => '<path d="M6 8h12a4 4 0 0 1 4 4v3a3 3 0 0 1-5 2l-2-2H9l-2 2a3 3 0 0 1-5-2v-3a4 4 0 0 1 4-4zM7 10v4M5 12h4M16 12h.01"/>',
    'reservations' => '<path d="M4 5h16v16H4zM4 10h16M8 3v4M16 3v4"/>',
    'avis' => '<path d="M12 3l3 6 6 1-4.5 4 1 6-5.5-3-5.5 3 1-6L3 10l6-1z"/>',
    'reclamations' => '<path d="M12 3l10 18H2zM12 10v5M12 18h.01"/>',
];
$icon = static fn(string $key): string => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $icons[$key] . '</svg>';
$base = baseUrl();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($sections[$section]) ?> · Administration | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $base ?>/assets/css/espace.css">
    <link rel="stylesheet" href="<?= $base ?>/assets/css/admin.css">
    <script src="<?= $base ?>/assets/js/admin.js" defer></script>
</head>
<body class="adm">
<header class="space-header">
    <nav class="space-topbar" aria-label="Navigation principale">
        <a class="space-brand" href="<?= $base ?>/">Game<span>Rent</span></a>
        <a href="<?= $base ?>/">Accueil</a>
        <a class="space-top-account adm-account" href="<?= $base ?>/profil" title="Mon compte"><?= e($user['surnom']) ?></a>
    </nav>
</header>
<div class="adm-shell">
    <aside class="adm-side">
        <nav aria-label="Sections d’administration">
            <?php foreach ($sections as $key => $label): ?>
                <a href="?section=<?= $key ?>"<?= $key === $section ? ' aria-current="page"' : '' ?>><?= $icon($key) ?><span><?= $label ?></span></a>
            <?php endforeach; ?>
        </nav>
        <div class="adm-side-end">
            <a class="page-btn" href="<?= $base ?>/profil">Mon compte</a>
            <?php actionButton('logout', 0, 'Déconnexion'); ?>
        </div>
    </aside>
    <main class="adm-main">
        <div class="adm-head">
            <h1><?= $sections[$section] ?></h1>
            <?php if ($section !== 'statistiques'): ?>
                <input type="search" class="adm-search" placeholder="Rechercher dans la liste" aria-label="Rechercher dans la liste">
            <?php endif; ?>
        </div>
        <?php flash($error); ?>
        <div class="<?= $section === 'statistiques' ? 'adm-stats' : 'adm-panel page-scroll' ?>">
            <?php require __DIR__ . '/' . $section . '.php'; ?>
        </div>
        <p class="adm-none" hidden>Aucun résultat pour cette recherche.</p>
    </main>
</div>
</body>
</html>
