
<?php
$user = Auth::requireRole(['partenaire', 'admin']);
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$avatarInitials = strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= $escape(Csrf::token()) ?>">
    <meta name="app-base" content="<?= $escape($baseUrl) ?>">
    <title>Mes annonces | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/annonces.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/espace.css">
    <script src="<?= $baseUrl ?>/assets/js/espace.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/common.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/mes-annonces.js" defer></script>
</head>
<body class="space-body">
<header class="space-header">
    <nav class="space-topbar" aria-label="Navigation principale">
        <a class="space-brand" href="<?= $baseUrl ?>/">Game<span>Rent</span></a>
        <a href="<?= $baseUrl ?>/">Accueil</a>
        <a href="<?= $baseUrl ?>/espace">Mon espace</a>
        <?php require __DIR__ . '/../partials/space-search.php'; ?>
        <span class="space-top-account"><?= $escape($user['surnom']) ?></span>
    </nav>
</header>

<main class="space-layout">
    <aside class="space-sidebar">
        <div class="space-avatar" aria-hidden="true"><?= $escape($avatarInitials) ?></div>
        <strong><?= $escape($user['surnom']) ?></strong>
        <span class="space-role"><?= $user['role'] === 'admin' ? 'Administrateur' : 'Partenaire' ?></span>
        <nav aria-label="Navigation de mon espace">
            <a href="<?= $baseUrl ?>/espace">Mon tableau de bord</a>
            <a class="is-current" href="<?= $baseUrl ?>/mes-annonces">Mes annonces</a>
            <a href="<?= $baseUrl ?>/mes-reservations">Mes locations</a>
            <a href="<?= $baseUrl ?>/espace#messages">Messages</a>
            <a href="<?= $baseUrl ?>/mes-avis">Mes avis</a>
            <a href="<?= $baseUrl ?>/espace#profil">Mon profil</a>
            <a href="<?= $baseUrl ?>/espace#parametres">Paramètres</a>
        </nav>
        <button class="space-logout" id="space-logout" type="button">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>
            <span>Déconnexion</span>
        </button>
    </aside>

    <div class="space-content">
        <section class="space-section">
            <div class="space-heading">
                <div>
                    <p class="space-eyebrow">VOTRE CATALOGUE</p>
                    <h1>Mes annonces</h1>
                </div>
                <a class="button primary space-new-listing" href="<?= $baseUrl ?>/annonce/formulaire">+ Nouvelle annonce</a>
            </div>
            <p id="message" class="message" role="status" aria-live="polite" hidden></p>
            <div id="annonces">
                <p class="space-empty">Chargement de vos annonces…</p>
            </div>
        </section>
    </div>
</main>
</body>
</html>
