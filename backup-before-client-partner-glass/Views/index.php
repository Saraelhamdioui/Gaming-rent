<?php
declare(strict_types=1);

$user = Auth::user();
$canUseFavorites = $user !== null && in_array($user['role'], ['client', 'partenaire'], true);
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}

$db = Database::connection();
$listingSql = "SELECT a.id AS annonce_id, o.nom, o.photo, c.nom AS categorie,
                      a.prix_jour, COALESCE(NULLIF(u.ville, ''), a.ville) AS ville,
                      a.date_disponibilite, a.heure_disponibilite,
                      a.date_fin_disponibilite, a.heure_fin_disponibilite,
                      a.premium_debut, a.premium_fin,
                      CASE WHEN a.premium_debut <= CURDATE() AND a.premium_fin >= CURDATE()
                           THEN CASE a.premium_duree WHEN 7 THEN 10 WHEN 15 THEN 15 WHEN 30 THEN 20 ELSE 0 END
                           ELSE 0 END AS remise_pourcentage
               FROM annonce a
               JOIN objet o ON o.id = a.objet_id
               JOIN categorie c ON c.id = o.categorie_id
               LEFT JOIN utilisateur u ON u.id = o.partenaire_id
               WHERE a.statut = 'active'
                 AND (
                   a.date_fin_disponibilite IS NULL
                   OR TIMESTAMP(a.date_fin_disponibilite, COALESCE(a.heure_fin_disponibilite, '23:59:59')) >= NOW()
                 )
                 AND NOT EXISTS (
                   SELECT 1 FROM reservation r
                   WHERE r.annonce_id = a.id
                     AND (
                       (r.statut = 'en_attente'
                         AND r.date_creation > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                         AND TIMESTAMP(r.date_fin, COALESCE(r.heure_fin, '23:59:59')) > NOW())
                       OR (
                         r.statut IN ('confirmee', 'en_cours')
                         AND TIMESTAMP(r.date_fin, COALESCE(r.heure_fin, '23:59:59')) > NOW()
                       )
                     )
                 )";

$premiumQuery = $db->query(
    $listingSql . " AND a.premium_debut <= CURDATE() AND a.premium_fin >= CURDATE()
                    ORDER BY a.premium_fin DESC, a.date_creation DESC
                    LIMIT 4"
);
$premiumAnnonces = $premiumQuery->fetchAll();

$recentQuery = $db->query(
    $listingSql . ' ORDER BY a.date_creation DESC LIMIT 5'
);
$recentAnnonces = $recentQuery->fetchAll();

$categoryDefinitions = [];
$categoryAnnonces = [];
if ($user) {
    $categoryDefinitions = [
        'societe' => ['title' => 'Jeux de société'],
        'video' => ['title' => 'Jeux vidéo'],
        'materiel' => ['title' => 'Matériel gaming'],
    ];
    $categoryIds = [];
    foreach ($db->query('SELECT id, nom FROM categorie') as $category) {
        $name = mb_strtolower($category['nom'], 'UTF-8');
        if (strpos($name, 'soci') !== false || strpos($name, 'board') !== false) {
            $categoryIds['societe'] = (int) $category['id'];
        } elseif (strpos($name, 'vid') !== false || strpos($name, 'console') !== false) {
            $categoryIds['video'] = (int) $category['id'];
        } elseif (strpos($name, 'mat') !== false || strpos($name, 'gaming') !== false) {
            $categoryIds['materiel'] = (int) $category['id'];
        }
    }
    $categoryQuery = $db->prepare(
        $listingSql . ' AND c.id = ? ORDER BY a.date_creation DESC LIMIT 6'
    );
    foreach ($categoryDefinitions as $key => $category) {
        $categoryAnnonces[$key] = [];
        if (!isset($categoryIds[$key])) {
            continue;
        }
        $categoryQuery->execute([$categoryIds[$key]]);
        $categoryAnnonces[$key] = $categoryQuery->fetchAll();
    }
}

$favoriteIds = [];
$favoriteAnnonces = [];
$notifications = [];
$unreadNotificationCount = 0;
if ($canUseFavorites) {
    $favorites = new Favori($db);
    $favoriteIds = $favorites->idsForClient((int) $user['id']);
    $favoriteAnnonces = $favorites->forClient((int) $user['id']);

    $notificationModel = new Notification($db);
    Notification::safeSyncEvaluationReminders($db);
    $unreadNotificationCount = $notificationModel->unreadCount((int) $user['id']);
    $notifications = $notificationModel->history((int) $user['id'], 5);
}

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$catalogueUrl = $baseUrl . '/annonces';
$reservationUrl = static function (array $annonce) use ($baseUrl, $user): string {
    if ($user && $user['role'] === 'client') {
        return $baseUrl . '/reserver?annonce_id=' . (int) $annonce['annonce_id'];
    }

    return $baseUrl . '/annonces';
};
$productImage = static function (array $annonce) use ($baseUrl): string {
    $search = strtolower($annonce['categorie'] . ' ' . $annonce['nom']);
    $image = 'controller.jpg';

    if (strpos($search, 'soci') !== false || strpos($search, 'board') !== false) {
        $image = 'board-games.jpg';
    } elseif (strpos($search, 'vr') !== false || strpos($search, 'realite virtuelle') !== false) {
        $image = 'vr-headset.jpg';
    } elseif (strpos($search, 'casque') !== false || strpos($search, 'audio') !== false) {
        $image = 'headset.jpg';
    } elseif (strpos($search, 'pc') !== false || strpos($search, 'ordinateur') !== false || strpos($search, 'laptop') !== false) {
        $image = 'gaming-laptop.jpg';
    } elseif (strpos($search, 'switch') !== false || strpos($search, 'portable') !== false) {
        $image = 'handheld-console.jpg';
    } elseif (strpos($search, 'console') !== false || strpos($search, 'playstation') !== false || strpos($search, 'ps5') !== false) {
        $image = 'console.jpg';
    }

    return $baseUrl . '/assets/images/products/' . $image;
};
$renderListings = static function (array $annonces, bool $isPremium) use ($canUseFavorites, $escape, $favoriteIds, $productImage, $reservationUrl, $user): void {
    foreach ($annonces as $annonce):
        $annonceId = (int) $annonce['annonce_id'];
        $isFavorite = in_array($annonceId, $favoriteIds, true);
        $hasPremium = $isPremium || (
            !empty($annonce['premium_debut'])
            && !empty($annonce['premium_fin'])
            && $annonce['premium_debut'] <= date('Y-m-d')
            && $annonce['premium_fin'] >= date('Y-m-d')
        );
        ?>
        <article class="home-product" data-annonce-id="<?= $annonceId ?>">
            <a class="home-product-image" href="<?= $escape($reservationUrl($annonce)) ?>">
                <?php if (!empty($annonce['photo'])): ?>
                    <img src="<?= $escape($annonce['photo']) ?>" alt="<?= $escape($annonce['nom']) ?>" loading="lazy">
                <?php else: ?>
                    <img src="<?= $escape($productImage($annonce)) ?>" alt="<?= $escape($annonce['nom']) ?>" loading="lazy">
                <?php endif; ?>
                <?php if ($hasPremium): ?>
                    <span class="home-badge">Premium</span>
                <?php endif; ?>
            </a>
            <?php if ($canUseFavorites): ?>
                <button class="home-favorite-toggle<?= $isFavorite ? ' is-favorite' : '' ?>"
                        type="button" data-annonce-id="<?= $annonceId ?>" data-favorite="<?= $isFavorite ? 'true' : 'false' ?>"
                        aria-label="<?= $isFavorite ? 'Retirer des favoris' : 'Ajouter aux favoris' ?> : <?= $escape($annonce['nom']) ?>"
                        aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
                </button>
            <?php elseif (!$user): ?>
                <a class="home-favorite-toggle" href="<?= $baseUrl ?>/connexion"
                   aria-label="Connectez-vous pour ajouter <?= $escape($annonce['nom']) ?> aux favoris">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
                </a>
            <?php endif; ?>
            <div class="home-product-details">
                <p class="home-product-category"><?= $escape($annonce['categorie']) ?></p>
                <h3><a href="<?= $escape($reservationUrl($annonce)) ?>"><?= $escape($annonce['nom']) ?></a></h3>
                <?php if ((int) $annonce['remise_pourcentage'] > 0):
                    $discountedDailyPrice = PremiumPricing::discountedPriceCents(
                        (float) $annonce['prix_jour'],
                        (int) $annonce['remise_pourcentage']
                    ) / 100;
                    ?>
                    <p class="home-product-price is-discounted">
                        <del><?= number_format((float) $annonce['prix_jour'], 2, ',', ' ') ?> MAD / jour</del>
                        <strong><?= number_format($discountedDailyPrice, 2, ',', ' ') ?> MAD <span>/ jour</span></strong>
                        <small>-<?= (int) $annonce['remise_pourcentage'] ?>% avec Premium</small>
                    </p>
                <?php else: ?>
                    <p class="home-product-price"><?= number_format((float) $annonce['prix_jour'], 2, ',', ' ') ?> MAD <span>/ jour</span></p>
                <?php endif; ?>
                <p class="home-product-city"><span aria-hidden="true">⌖</span> <?= $escape($annonce['ville']) ?></p>
                <p class="home-product-city">
                    Disponible dès <?= $escape(date('d/m/Y', strtotime($annonce['date_disponibilite']))) ?>
                    <?= $annonce['heure_disponibilite'] ? 'à ' . $escape(substr($annonce['heure_disponibilite'], 0, 8)) : '' ?>
                    <?php if ($annonce['date_fin_disponibilite']): ?>
                        · jusqu’au <?= $escape(date('d/m/Y', strtotime($annonce['date_fin_disponibilite']))) ?>
                        <?= $annonce['heure_fin_disponibilite'] ? 'à ' . $escape(substr($annonce['heure_fin_disponibilite'], 0, 8)) : '' ?>
                    <?php endif; ?>
                </p>
                <?php if ($user && $user['role'] === 'client'): ?>
                    <a class="home-rent-link" href="<?= $escape($reservationUrl($annonce)) ?>">Réserver <span aria-hidden="true">→</span></a>
                <?php endif; ?>
            </div>
        </article>
        <?php
    endforeach;
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-base" content="<?= $escape($baseUrl) ?>">
    <meta name="csrf-token" content="<?= $escape(Csrf::token()) ?>">
    <title>Gaming Rent — Louez, jouez, profitez</title>
    <script>
        // Splash d'intro : accueil uniquement, une seule fois par session (hors ancre et « réduire les animations »).
        (function () {
            try {
                var d = document.documentElement;
                if (location.hash || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                if (sessionStorage.getItem('gr-splash-seen') === '1') return;
                sessionStorage.setItem('gr-splash-seen', '1');
                d.className += ' gr-splash-pending gr-splash-hold';
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/splash.css">
    <script src="<?= $baseUrl ?>/assets/js/splash.js" defer></script>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/homepage.css">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/hero-galaxy.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/search-beam.css">
    <script src="<?= $baseUrl ?>/assets/js/homepage.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/hero-galaxy.js" defer></script>
</head>
<body>
<div class="fluid-bg" aria-hidden="true">
    <canvas class="fluid-canvas"></canvas>
    <div class="fluid-grain"></div>
    <div class="fluid-overlay"></div>
</div>
<header class="site-header home-header">
    <nav class="shell nav" aria-label="Navigation principale">
        <a class="brand" href="<?= $baseUrl ?>/" aria-label="Gaming Rent, accueil">
            <svg viewBox="0 0 40 40" aria-hidden="true">
                <rect width="40" height="40" rx="12" fill="#8255f7"/>
                <path d="M11 14h18c4 0 7 13 3 14-2 1-5-4-7-4H15c-2 0-5 5-7 4-4-1-1-14 3-14Z" fill="none" stroke="white" stroke-width="2"/>
                <path d="M14 17v8m-4-4h8m7-2h.1m4 4h.1" stroke="white" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
            Gaming<span>Rent</span>
        </a>
        <a class="nav-link" href="<?= $baseUrl ?>/">Accueil</a>
        <a class="nav-link" href="#univers">Catégories</a>
        <?php if ($user && in_array($user['role'], ['client', 'partenaire'], true)): ?>
            <form class="home-nav-search" action="<?= $catalogueUrl ?>" method="get" role="search">
                <label class="visually-hidden" for="nav-query">Rechercher dans le catalogue</label>
                <input id="nav-query" type="search" name="q" placeholder="Rechercher un jeu, une console..." maxlength="100">
                <button class="search-beam" type="submit" aria-label="Rechercher"><span aria-hidden="true">⌕</span></button>
            </form>
        <?php endif; ?>
        <div class="nav-actions">
            <?php if ($user): ?>
                <?php if ($canUseFavorites): ?>
                    <a class="home-nav-icon home-nav-favorites" href="#favoris" aria-label="Mes favoris">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
                        <span id="home-favorite-count"><?= count($favoriteIds) ?></span>
                    </a>
                    <details class="home-notifications">
                        <summary class="home-nav-icon" aria-label="Notifications">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"/></svg>
                            <?php if ($unreadNotificationCount > 0): ?>
                                <span class="home-notification-count"><?= $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount ?></span>
                            <?php endif; ?>
                        </summary>
                        <div class="home-notification-popover">
                            <h2><a href="<?= $baseUrl ?>/notifications">Notifications</a></h2>
                            <?php if ($notifications === []): ?>
                                <p>Vous êtes à jour.</p>
                            <?php else: ?>
                                <ul>
                                    <?php foreach ($notifications as $notification): ?>
                                        <li>
                                            <?php $presentation = $notificationModel->presentation($notification, $baseUrl, $user['role']); ?>
                                            <a href="<?= $escape($presentation['href']) ?>">
                                                <strong><?= $escape($presentation['text']) ?></strong>
                                                <time><?= $escape(date('d/m/Y H:i', strtotime($notification['date_envoi']))) ?></time>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </details>
                <?php elseif ($user['role'] === 'partenaire'): ?>
                    <a class="button outline" href="<?= $baseUrl ?>/premium">Premium</a>
                <?php endif; ?>
                <a class="button outline home-bookings-link" href="<?= $baseUrl ?>/espace"
                   aria-label="Mon espace">
                    <span>Mon espace</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h5"/></svg>
                </a>
                <a class="button primary home-profile-link" href="<?= $baseUrl ?>/profil">Mon profil</a>
            <?php else: ?>
                <a class="button quiet" href="<?= $baseUrl ?>/connexion">Connexion</a>
                <a class="button primary" href="<?= $baseUrl ?>/inscription">Créer un compte</a>
            <?php endif; ?>
        </div>
    </nav>
</header>

<main class="shell home-main">
    <section class="hero<?= $user ? ' hero-authenticated' : '' ?>" aria-labelledby="hero-title">
        <div class="hero-copy">
            <div class="eyebrow hero-eyebrow hero-anim" style="--d:.15s"><span></span> LOCATION ENTRE PARTICULIERS</div>
            <h1 id="hero-title">
                <span class="hero-line"><span class="hero-anim" style="--d:.3s">Louez.</span></span>
                <span class="hero-line"><span class="hero-anim" style="--d:.45s">Jouez.</span></span>
                <span class="hero-line"><span class="hero-anim" style="--d:.6s"><em>Profitez.</em></span></span>
            </h1>
            <p class="hero-text hero-anim" style="--d:.85s">Consoles, jeux et accessoires. Votre prochain univers gaming commence ici.</p>
            <div class="hero-actions hero-anim" style="--d:1s">
                <a class="button primary" href="#univers">Explorer les univers <span aria-hidden="true">↓</span></a>
                <a class="button outline" href="<?= $user ? $baseUrl . '/espace' : $baseUrl . '/inscription' ?>">
                    <?= $user ? 'Mon espace' : 'Nous rejoindre' ?>
                </a>
            </div>
        </div>
        <div class="hero-art hero-anim" style="--d:.5s" aria-hidden="true">
            <svg viewBox="0 0 640 550" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="pad" x1="0" y1="0" x2=".8" y2="1"><stop stop-color="#fbf9ff"/><stop offset=".55" stop-color="#c9bced"/><stop offset="1" stop-color="#8979ba"/></linearGradient>
                    <linearGradient id="edge" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#433568"/><stop offset="1" stop-color="#171125"/></linearGradient>
                    <radialGradient id="halo"><stop stop-color="#925aff" stop-opacity=".38"/><stop offset="1" stop-color="#925aff" stop-opacity="0"/></radialGradient>
                    <linearGradient id="ring"><stop stop-color="#ba91ff"/><stop offset="1" stop-color="#6940d2" stop-opacity=".1"/></linearGradient>
                </defs>
                <circle cx="325" cy="270" r="260" fill="url(#halo)"/>
                <g fill="none" stroke="url(#ring)"><ellipse cx="320" cy="275" rx="256" ry="206" transform="rotate(-19 320 275)" stroke-width="1.5"/><ellipse cx="320" cy="275" rx="215" ry="248" transform="rotate(35 320 275)" stroke-dasharray="5 13" opacity=".55"/><circle cx="320" cy="275" r="175" opacity=".2"/></g>
                <g fill="#a98aff"><circle cx="89" cy="179" r="4"/><circle cx="543" cy="130" r="5"/><circle cx="490" cy="447" r="4"/><path d="M91 366v30m-15-15h30M532 343v22m-11-11h22" stroke="#a98aff" stroke-width="2"/></g>
                <g transform="translate(70 58) rotate(-12 250 210)">
                    <path d="M131 149Q156 123 203 142h94q47-19 72 7c46 45 84 176 65 208-15 26-44 8-72-23l-53-58H191l-53 58c-28 31-57 49-72 23-19-32 19-163 65-208Z" fill="#100b20" opacity=".65" transform="translate(0 23)"/>
                    <path d="M131 149Q156 123 203 142h94q47-19 72 7c46 45 84 176 65 208-15 26-44 8-72-23l-53-58H191l-53 58c-28 31-57 49-72 23-19-32 19-163 65-208Z" fill="url(#edge)" stroke="#a486f5" stroke-width="2" transform="translate(0 10)"/>
                    <path d="M131 139Q156 113 203 132h94q47-19 72 7c46 45 84 176 65 208-15 26-44 8-72-23l-53-58H191l-53 58c-28 31-57 49-72 23-19-32 19-163 65-208Z" fill="url(#pad)" stroke="#f2e9ff" stroke-width="2"/>
                    <path d="M194 132h112l13 70-31 32h-76l-31-32Z" fill="#30254d" stroke="#9680d0" stroke-width="2"/>
                    <path d="M210 143h80l7 48h-94Z" fill="#171228" stroke="#65558f"/><path d="M218 204h64" stroke="#a27cff" stroke-width="4" stroke-linecap="round"/>
                    <g fill="#29223c" stroke="#8e7dae" stroke-width="1.5"><circle cx="201" cy="238" r="26"/><circle cx="299" cy="238" r="26"/><circle cx="201" cy="238" r="17" fill="#4e416e"/><circle cx="299" cy="238" r="17" fill="#4e416e"/></g>
                    <path d="M139 158h17v17h17v17h-17v17h-17v-17h-17v-17h17Z" fill="#342b4b" stroke="#9a8abf" stroke-width="1.5"/>
                    <g fill="#342b4b" stroke="#a393c8"><circle cx="351" cy="161" r="12"/><circle cx="374" cy="184" r="12"/><circle cx="351" cy="207" r="12"/><circle cx="328" cy="184" r="12"/></g>
                    <g fill="none" stroke="#c9aaff" stroke-width="2"><path d="m351 155-6 11h12Z"/><circle cx="374" cy="184" r="5"/><path d="m346 202 10 10m0-10-10 10"/><rect x="323" y="179" width="10" height="10" rx="1"/></g>
                </g>
            </svg>
            <span class="art-label">01 / GAME MODE</span>
        </div>
    </section>

    <?php if (!$user): ?>
        <section class="categories" id="univers" aria-labelledby="categories-title">
            <div class="section-heading">
                <h2 id="categories-title">À quoi on joue ?</h2>
                <span>3 univers</span>
            </div>
            <div class="category-grid">
                <a class="category board" href="<?= $catalogueUrl ?>?q=jeux%20de%20soci%C3%A9t%C3%A9">
                    <svg viewBox="0 0 100 80" aria-hidden="true"><g transform="rotate(-13 45 38)"><rect x="14" y="12" width="45" height="50" rx="10" fill="#d5baff"/><g fill="#52328a"><circle cx="26" cy="24" r="4"/><circle cx="47" cy="24" r="4"/><circle cx="36" cy="37" r="4"/><circle cx="26" cy="50" r="4"/><circle cx="47" cy="50" r="4"/></g></g><g transform="rotate(15 68 52)"><rect x="51" y="31" width="34" height="39" rx="8" fill="#8052df"/><g fill="#fff"><circle cx="61" cy="42" r="3"/><circle cx="75" cy="59" r="3"/><circle cx="68" cy="51" r="3"/></g></g></svg>
                    <div><span>01</span><h3>Jeux de société</h3></div>
                </a>
                <a class="category video" href="<?= $catalogueUrl ?>?q=jeu%20vid%C3%A9o">
                    <svg viewBox="0 0 100 80" aria-hidden="true"><g transform="rotate(-9 50 40)"><rect x="10" y="15" width="80" height="49" rx="13" fill="#30234d" stroke="#af98e8" stroke-width="2"/><rect x="28" y="23" width="44" height="33" rx="3" fill="#b39af3"/><path d="M18 31v16m-7-8h14" stroke="#fff" stroke-width="3"/><circle cx="80" cy="33" r="3" fill="#fff"/><circle cx="80" cy="47" r="3" fill="#fff"/><path d="m36 49 12-15 8 8 8-10" stroke="#5f3db8" fill="none" stroke-width="3"/></g></svg>
                    <div><span>02</span><h3>Jeux vidéo</h3></div>
                </a>
                <a class="category gear" href="<?= $catalogueUrl ?>?q=mat%C3%A9riel%20gaming">
                    <svg viewBox="0 0 100 80" aria-hidden="true"><path d="M20 47V35a30 30 0 0 1 60 0v12" fill="none" stroke="#cdb4ff" stroke-width="9"/><rect x="13" y="36" width="23" height="32" rx="9" fill="#8659e8"/><rect x="64" y="36" width="23" height="32" rx="9" fill="#8659e8"/><path d="M76 68q-6 8-25 5" stroke="#d8c5ff" stroke-width="4" fill="none"/><circle cx="48" cy="73" r="4" fill="#fff"/></svg>
                    <div><span>03</span><h3>Matériel gaming</h3></div>
                </a>
            </div>
            <p class="catalogue-note">Catalogue en cours de développement.</p>
        </section>
    <?php else: ?>
        <section class="home-categories" id="univers" aria-labelledby="categories-title">
            <div class="home-section-heading">
                <div>
                    <p class="home-kicker">TROUVEZ VOTRE UNIVERS</p>
                    <h2 id="categories-title">Explorez les catégories</h2>
                </div>
                <a class="home-see-all" href="<?= $catalogueUrl ?>">Tout le catalogue <span aria-hidden="true">→</span></a>
            </div>
            <div class="home-category-grid">
                <a class="home-category-card home-category-board"
                   href="#categorie-societe">
                    <svg class="home-category-icon" viewBox="0 0 100 80" aria-hidden="true"><g transform="rotate(-13 45 38)"><rect x="14" y="12" width="45" height="50" rx="10" fill="#d5baff"/><g fill="#52328a"><circle cx="26" cy="24" r="4"/><circle cx="47" cy="24" r="4"/><circle cx="36" cy="37" r="4"/><circle cx="26" cy="50" r="4"/><circle cx="47" cy="50" r="4"/></g></g><g transform="rotate(15 68 52)"><rect x="51" y="31" width="34" height="39" rx="8" fill="#8052df"/><g fill="#fff"><circle cx="61" cy="42" r="3"/><circle cx="75" cy="59" r="3"/><circle cx="68" cy="51" r="3"/></g></g></svg>
                    <span class="home-category-copy"><span>01</span><strong>Jeux de société</strong></span>
                </a>
                <a class="home-category-card home-category-console"
                   href="#categorie-video">
                    <svg class="home-category-icon" viewBox="0 0 100 80" aria-hidden="true"><g transform="rotate(-9 50 40)"><rect x="10" y="15" width="80" height="49" rx="13" fill="#30234d" stroke="#af98e8" stroke-width="2"/><rect x="28" y="23" width="44" height="33" rx="3" fill="#b39af3"/><path d="M18 31v16m-7-8h14" stroke="#fff" stroke-width="3"/><circle cx="80" cy="33" r="3" fill="#fff"/><circle cx="80" cy="47" r="3" fill="#fff"/><path d="m36 49 12-15 8 8 8-10" stroke="#5f3db8" fill="none" stroke-width="3"/></g></svg>
                    <span class="home-category-copy"><span>02</span><strong>Jeux vidéo</strong></span>
                </a>
                <a class="home-category-card home-category-gear"
                   href="#categorie-materiel">
                    <svg class="home-category-icon" viewBox="0 0 100 80" aria-hidden="true"><path d="M20 47V35a30 30 0 0 1 60 0v12" fill="none" stroke="#cdb4ff" stroke-width="9"/><rect x="13" y="36" width="23" height="32" rx="9" fill="#8659e8"/><rect x="64" y="36" width="23" height="32" rx="9" fill="#8659e8"/><path d="M76 68q-6 8-25 5" stroke="#d8c5ff" stroke-width="4" fill="none"/><circle cx="48" cy="73" r="4" fill="#fff"/></svg>
                    <span class="home-category-copy"><span>03</span><strong>Matériel gaming</strong></span>
                </a>
            </div>
        </section>

        <section class="home-listing-section" aria-labelledby="premium-title">
            <div class="home-section-heading">
                <div>
                    <p class="home-kicker">À LA UNE</p>
                    <h2 id="premium-title"><span aria-hidden="true">✦</span> Annonces Premium</h2>
                </div>
                <a class="home-see-all" href="<?= $catalogueUrl ?>">Voir plus <span aria-hidden="true">→</span></a>
            </div>
            <?php if ($premiumAnnonces === []): ?>
                <p class="home-empty">Les annonces Premium apparaîtront ici dès qu’un partenaire en activera une.</p>
            <?php else: ?>
                <div class="home-product-grid home-premium-grid">
                    <?php $renderListings($premiumAnnonces, true); ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="home-listing-section home-recent-section" aria-labelledby="recent-title">
            <div class="home-section-heading">
                <div>
                    <p class="home-kicker">NOUVEAUTÉS</p>
                    <h2 id="recent-title"><span aria-hidden="true">◷</span> Annonces récentes</h2>
                </div>
                <a class="home-see-all" href="<?= $catalogueUrl ?>">Voir plus <span aria-hidden="true">→</span></a>
            </div>
            <?php if ($recentAnnonces === []): ?>
                <p class="home-empty">Aucune annonce n’est encore publiée. Revenez bientôt découvrir les nouveautés.</p>
            <?php else: ?>
                <div class="home-product-grid home-recent-grid">
                    <?php $renderListings($recentAnnonces, false); ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($user): ?>
        <?php foreach ($categoryDefinitions as $key => $category): ?>
            <section class="home-category-products" id="categorie-<?= $escape($key) ?>"
                     aria-labelledby="categorie-title-<?= $escape($key) ?>">
                <div class="home-section-heading">
                    <div>
                        <p class="home-kicker">DÉCOUVRIR LA CATÉGORIE</p>
                        <h2 id="categorie-title-<?= $escape($key) ?>"><?= $escape($category['title']) ?></h2>
                    </div>
                    <a class="home-see-all" href="<?= $catalogueUrl ?>?q=<?= rawurlencode($category['title']) ?>">
                        Voir le catalogue <span aria-hidden="true">→</span>
                    </a>
                </div>
                <?php if ($categoryAnnonces[$key] === []): ?>
                    <p class="home-empty">Aucune annonce disponible dans cette catégorie pour le moment.</p>
                <?php else: ?>
                    <div class="home-product-grid home-category-product-grid">
                        <?php $renderListings($categoryAnnonces[$key], false); ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($canUseFavorites): ?>
        <section class="home-listing-section home-favorites-section" id="favoris" aria-labelledby="favorites-title">
            <div class="home-section-heading">
                <div>
                    <p class="home-kicker">VOTRE SÉLECTION</p>
                    <h2 id="favorites-title">Mes favoris</h2>
                </div>
            </div>
            <?php if ($favoriteAnnonces === []): ?>
                <p class="home-empty">Vos annonces favorites apparaîtront ici.</p>
            <?php else: ?>
                <div class="home-product-grid home-recent-grid">
                    <?php $renderListings($favoriteAnnonces, false); ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<footer class="home-footer">
    <div class="shell home-footer-inner">
        <a class="brand" href="<?= $baseUrl ?>/">Gaming<span>Rent</span></a>
        <p>Votre plateforme de location gaming au Maroc.</p>
        <div><a href="<?= $baseUrl ?>/">Accueil</a><a href="<?= $catalogueUrl ?>">Catalogue</a><a href="<?= $baseUrl ?>/connexion">Contact</a></div>
        <small>© <?= date('Y') ?> Gaming Rent</small>
    </div>
</footer>
<p class="home-feedback" id="home-feedback" role="status" aria-live="polite" hidden></p>
</body>
</html>
