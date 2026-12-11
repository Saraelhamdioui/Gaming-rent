<?php
declare(strict_types=1);
$user = Auth::requireRole(['client', 'partenaire']);
$pageTitle = $user['role'] === 'partenaire' ? 'Mes locations' : 'Mes réservations';
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-base" content="<?= htmlspecialchars($baseUrl, ENT_QUOTES) ?>">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES) ?>">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES) ?> | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/reservation.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/espace.css">
    <script src="<?= $baseUrl ?>/assets/js/espace.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/reservations.js" defer></script>
</head>
<body class="space-body">
<?php if ($user['role'] === 'partenaire'): ?>
    <?php $avatarInitials = strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)); ?>
    <header class="space-header">
        <nav class="space-topbar" aria-label="Navigation principale">
            <a class="space-brand" href="<?= $baseUrl ?>/">Game<span>Rent</span></a>
            <a href="<?= $baseUrl ?>/">Accueil</a>
            <a href="<?= $baseUrl ?>/espace">Mon espace</a>
            <span class="space-top-account"><?= htmlspecialchars($user['surnom'], ENT_QUOTES) ?></span>
        </nav>
    </header>
    <main class="space-layout">
        <aside class="space-sidebar">
            <div class="space-avatar" aria-hidden="true"><?= htmlspecialchars($avatarInitials, ENT_QUOTES) ?></div>
            <strong><?= htmlspecialchars($user['surnom'], ENT_QUOTES) ?></strong>
            <span class="space-role">Partenaire</span>
            <nav aria-label="Navigation de mon espace">
                <a href="<?= $baseUrl ?>/espace">Mon tableau de bord</a>
                <a href="<?= $baseUrl ?>/mes-annonces">Mes annonces</a>
                <a class="is-current" href="<?= $baseUrl ?>/mes-reservations">Mes locations</a>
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
                        <p class="space-eyebrow">PLANIFICATION</p>
                        <h2>Disponibilités du matériel</h2>
                    </div>
                </div>
                <div id="partner-availability-calendar" class="reservation-calendar" aria-live="polite">
                    <p class="space-empty">Chargement du calendrier…</p>
                </div>
            </section>
            <section class="space-section">
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">SUIVI DE VOS CLIENTS</p>
                        <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES) ?></h1>
                    </div>
                </div>
                <div class="reservation-list-controls">
                    <label>
                        Filtrer par statut
                        <select id="reservation-status-filter">
                            <option value="">Tous les statuts</option>
                            <option value="en_attente">En attente</option>
                            <option value="confirmee">Confirmées</option>
                            <option value="en_cours">En cours</option>
                            <option value="terminee">Terminées</option>
                            <option value="refusee">Refusées</option>
                            <option value="annulee">Annulées</option>
                        </select>
                    </label>
                    <label>
                        Rechercher un client ou un objet
                        <input id="reservation-search" type="search" placeholder="Nom du client ou matériel">
                    </label>
                    <span id="reservation-filter-count" role="status"></span>
                </div>
                <div id="my-reservations" data-role="<?= htmlspecialchars($user['role'], ENT_QUOTES) ?>">
                    <p class="space-empty">Chargement des locations…</p>
                </div>
                <p id="reservation-message" class="space-reservation-message" role="status" aria-live="polite"></p>
            </section>
        </div>
    </main>
<?php else: ?>
    <?php $avatarInitials = strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)); ?>
    <header class="space-header">
        <nav class="space-topbar" aria-label="Navigation principale">
            <a class="space-brand" href="<?= $baseUrl ?>/">Game<span>Rent</span></a>
            <a href="<?= $baseUrl ?>/">Accueil</a>
            <a href="<?= $baseUrl ?>/#univers">Catégories</a>
            <form action="<?= $baseUrl ?>/annonces" method="get" role="search">
                <label class="visually-hidden" for="client-space-search">Rechercher</label>
                <input id="client-space-search" name="q" type="search" placeholder="Rechercher...">
            </form>
            <a class="space-bell" href="<?= $baseUrl ?>/espace#notifications" aria-label="Mes notifications">♧</a>
            <a class="space-top-account" href="<?= $baseUrl ?>/espace#profil">Mon profil</a>
        </nav>
    </header>
    <main class="space-layout">
        <aside class="space-sidebar">
            <div class="space-avatar" aria-hidden="true"><?= htmlspecialchars($avatarInitials, ENT_QUOTES) ?></div>
            <strong><?= htmlspecialchars($user['surnom'], ENT_QUOTES) ?></strong>
            <span class="space-role">Client</span>
            <nav aria-label="Navigation de mon espace">
                <a href="<?= $baseUrl ?>/espace#profil">Mon profil</a>
                <a class="is-current" href="<?= $baseUrl ?>/mes-reservations">Mes réservations</a>
                <a href="<?= $baseUrl ?>/espace#messages">Messages</a>
                <a href="<?= $baseUrl ?>/espace#notifications">Mes notifications</a>
                <a href="<?= $baseUrl ?>/espace#avis">Mes avis</a>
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
                        <p class="space-eyebrow">MON ESPACE CLIENT</p>
                        <h1>Mes réservations</h1>
                    </div>
                    <a class="space-text-link" href="<?= $baseUrl ?>/annonces">Découvrir les annonces →</a>
                </div>
                <div id="my-reservations" data-role="client">
                    <p class="space-empty">Chargement des réservations…</p>
                </div>
                <p id="reservation-message" class="space-reservation-message" role="status" aria-live="polite" hidden></p>
            </section>
        </div>
    </main>
    <footer class="space-footer">
        <span><strong>GameRent</strong> – Votre plateforme de location gaming</span>
        <span>Accueil · Catégories · À propos · Contact</span>
        <span>contact@gamerent.ma · Maroc</span>
    </footer>
<?php endif; ?>
</body>
</html>
