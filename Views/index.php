<?php
// La session permet d'adapter la navigation sans exposer de données privées.
$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gaming Rent — Location gaming</title>
    <link rel="stylesheet" href="/assets/css/home.css">
</head>
<body>
<header class="site-header">
    <nav class="shell nav" aria-label="Navigation principale">
        <a class="brand" href="/" aria-label="Gaming Rent, accueil"><svg viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="12" fill="#8255f7"/><path d="M11 14h18c4 0 7 13 3 14-2 1-5-4-7-4H15c-2 0-5 5-7 4-4-1-1-14 3-14Z" fill="none" stroke="white" stroke-width="2"/><path d="M14 17v8m-4-4h8m7-2h.1m4 4h.1" stroke="white" stroke-width="2.5" stroke-linecap="round"/></svg>Gaming<span>Rent</span></a>
        <a class="nav-link" href="#univers">Univers gaming</a>
        <div class="nav-actions">
            <?php if ($user): ?>
                <a class="button primary" href="/profil">Mon profil <span aria-hidden="true">↗</span></a>
            <?php else: ?>
                <a class="button quiet" href="/connexion">Connexion</a>
                <a class="button primary" href="/inscription">Créer un compte <span aria-hidden="true">↗</span></a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<main class="shell">
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero-copy">
            <div class="eyebrow"><span></span> LOCATION ENTRE PARTICULIERS</div>
            <h1 id="hero-title">Louez.<br>Jouez.<br><em>Profitez.</em></h1>
            <p>Consoles, jeux et accessoires. Votre prochain univers gaming commence ici.</p>
            <div class="hero-actions"><a class="button primary" href="#univers">Explorer les univers <span aria-hidden="true">↓</span></a><a class="button outline" href="<?= $user ? '/profil' : '/inscription' ?>"><?= $user ? 'Mon espace' : 'Nous rejoindre' ?></a></div>
        </div>
        <div class="hero-art" aria-hidden="true">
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
    <section class="categories" id="univers" aria-labelledby="categories-title">
        <div class="section-heading"><h2 id="categories-title">À quoi on joue ?</h2><span>3 univers</span></div>
        <!-- Le module annonces ajoutera les liens vers les véritables résultats. -->
        <div class="category-grid">
            <article class="category board"><svg viewBox="0 0 100 80" aria-hidden="true"><g transform="rotate(-13 45 38)"><rect x="14" y="12" width="45" height="50" rx="10" fill="#d5baff"/><g fill="#52328a"><circle cx="26" cy="24" r="4"/><circle cx="47" cy="24" r="4"/><circle cx="36" cy="37" r="4"/><circle cx="26" cy="50" r="4"/><circle cx="47" cy="50" r="4"/></g></g><g transform="rotate(15 68 52)"><rect x="51" y="31" width="34" height="39" rx="8" fill="#8052df"/><g fill="#fff"><circle cx="61" cy="42" r="3"/><circle cx="75" cy="59" r="3"/><circle cx="68" cy="51" r="3"/></g></g></svg><div><span>01</span><h3>Jeux de société</h3></div></article>
            <article class="category video"><svg viewBox="0 0 100 80" aria-hidden="true"><g transform="rotate(-9 50 40)"><rect x="10" y="15" width="80" height="49" rx="13" fill="#30234d" stroke="#af98e8" stroke-width="2"/><rect x="28" y="23" width="44" height="33" rx="3" fill="#b39af3"/><path d="M18 31v16m-7-8h14" stroke="#fff" stroke-width="3"/><circle cx="80" cy="33" r="3" fill="#fff"/><circle cx="80" cy="47" r="3" fill="#fff"/><path d="m36 49 12-15 8 8 8-10" stroke="#5f3db8" fill="none" stroke-width="3"/></g></svg><div><span>02</span><h3>Jeux vidéo</h3></div></article>
            <article class="category gear"><svg viewBox="0 0 100 80" aria-hidden="true"><path d="M20 47V35a30 30 0 0 1 60 0v12" fill="none" stroke="#cdb4ff" stroke-width="9"/><rect x="13" y="36" width="23" height="32" rx="9" fill="#8659e8"/><rect x="64" y="36" width="23" height="32" rx="9" fill="#8659e8"/><path d="M76 68q-6 8-25 5" stroke="#d8c5ff" stroke-width="4" fill="none"/><circle cx="48" cy="73" r="4" fill="#fff"/></svg><div><span>03</span><h3>Matériel gaming</h3></div></article>
        </div>
        <p class="catalogue-note">Catalogue en cours de développement.</p>
    </section>
</main>
<footer class="site-footer"><div class="shell footer-inner"><span>© <?= date('Y') ?> Gaming Rent</span><span>Location gaming · Maroc</span></div></footer>
</body>
</html>
