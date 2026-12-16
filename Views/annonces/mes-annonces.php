
<?php
$user = Auth::requireRole(['partenaire', 'admin']);
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$avatarInitials = strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1));
$pendingEvaluationCount = 0;
$pendingReservationCount = 0;
$unreadNotificationCount = 0;
if ($user['role'] === 'partenaire') {
    $db = Database::connection();
    $espace = new Espace($db);
    $pendingEvaluationCount = count($espace->pendingEvaluations((int) $user['id'], 'partenaire'));
    $pendingReservationCount = $espace->partnerStats((int) $user['id'])['locations_en_attente'];
    Notification::safeSyncEvaluationReminders($db);
    $unreadNotificationCount = (new Notification($db))->unreadCount((int) $user['id']);
    $headerNotificationCount = $unreadNotificationCount;
}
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
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/glass.css">
    <script defer src="<?= $baseUrl ?>/assets/js/glass.js"></script>
    <script src="<?= $baseUrl ?>/assets/js/espace.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/common.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/mes-annonces.js" defer></script>
</head>
<body class="space-body space-account-body">
<header class="space-header">
    <nav class="space-topbar" aria-label="Navigation principale">
        <button class="space-sidebar-toggle" id="space-sidebar-toggle" type="button" aria-controls="space-sidebar" aria-expanded="true" aria-label="Masquer le menu latéral">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
        </button>
        <a class="space-brand" href="<?= $baseUrl ?>/">Game<span>Rent</span></a>
        <a href="<?= $baseUrl ?>/">Accueil</a>
        <a href="<?= $baseUrl ?>/espace">Mon espace</a>
        <?php require __DIR__ . '/../partials/space-search.php'; ?>
        <?php if ($user['role'] === 'partenaire'): ?>
            <a class="space-bell" href="<?= $baseUrl ?>/notifications" aria-label="<?= $headerNotificationCount > 0 ? $headerNotificationCount . ' notifications' : 'Notifications' ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"/></svg>
                <?php if ($headerNotificationCount > 0): ?><span class="space-bell-count"><?= $headerNotificationCount > 99 ? '99+' : $headerNotificationCount ?></span><?php endif; ?>
            </a>
        <?php endif; ?>
        <span class="space-top-account"><?= $escape($user['surnom']) ?></span>
    </nav>
</header>

<main class="space-layout">
    <aside class="space-sidebar" id="space-sidebar">
        <div class="space-avatar" aria-hidden="true"><?= $escape($avatarInitials) ?></div>
        <strong><?= $escape($user['surnom']) ?></strong>
        <span class="space-role"><?= $user['role'] === 'admin' ? 'Administrateur' : 'Partenaire' ?></span>
        <nav aria-label="Navigation de mon espace">
            <a href="<?= $baseUrl ?>/espace"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7h-6v7H4a1 1 0 0 1-1-1V10Z"/></svg></span><span class="space-nav-label">Mon tableau de bord</span></a>
            <a class="is-current" href="<?= $baseUrl ?>/mes-annonces"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h6m-6 4h10"/></svg></span><span class="space-nav-label">Mes annonces</span></a>
            <a href="<?= $baseUrl ?>/mes-reservations"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><span class="space-nav-label">Mes locations</span><?php if ($pendingReservationCount > 0): ?><span class="space-side-count"><?= $pendingReservationCount ?></span><?php endif; ?></a>
            <a href="<?= $baseUrl ?>/notifications"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"/></svg></span><span class="space-nav-label">Mes notifications</span><?php if ($unreadNotificationCount > 0): ?><span class="space-side-count"><?= $unreadNotificationCount ?></span><?php endif; ?></a>
            <a href="<?= $baseUrl ?>/espace#messages"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/></svg></span><span class="space-nav-label">Messages</span></a>
            <a href="<?= $baseUrl ?>/mes-avis"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3l-5.6 2.9 1.1-6.2L3 9.6l6.2-.9L12 3Z"/></svg></span><span class="space-nav-label">Mes avis</span></a>
            <a href="<?= $baseUrl ?>/espace#reclamations"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V6l8-3Z"/><path d="M12 8v4m0 4h.01"/></svg></span><span class="space-nav-label">Réclamations</span></a>
            <a href="<?= $baseUrl ?>/espace#profil"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg></span><span class="space-nav-label">Mon profil</span></a>
            <a href="<?= $baseUrl ?>/espace#parametres"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.7Z"/></svg></span><span class="space-nav-label">Paramètres</span></a>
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
            <div id="annonces" data-space-pagination-items="tbody tr" data-space-pagination-label="annonces" data-space-pagination-page-size="6">
                <p class="space-empty">Chargement de vos annonces…</p>
            </div>
        </section>
    </div>
</main>
</body>
</html>
