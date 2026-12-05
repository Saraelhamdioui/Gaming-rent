<?php
$user = Auth::user();
?>
<header class="site-header">
    <nav class="shell nav" aria-label="Navigation principale">
        <a class="brand" href="/" aria-label="Gaming Rent, accueil">
            <svg viewBox="0 0 40 40" aria-hidden="true">
                <rect width="40" height="40" rx="12" fill="#8255f7" />
                <path d="M11 14h18c4 0 7 13 3 14-2 1-5-4-7-4H15c-2 0-5 5-7 4-4-1-1-14 3-14Z" fill="none" stroke="white" stroke-width="2" />
                <path d="M14 17v8m-4-4h8m7-2h.1m4 4h.1" stroke="white" stroke-width="2.5" stroke-linecap="round" />
            </svg>
            Gaming<span>Rent</span>
        </a>

        <a class="nav-link" href="/annonces">Catalogue</a>

        <div class="nav-actions">
            <?php if ($user): ?>
                <?php if (in_array($user['role'], ['partenaire', 'admin'], true)): ?>
                    <a class="button outline" href="/mes-annonces">Mes annonces</a>
                <?php endif; ?>
                <a class="button primary" href="/profil">Mon profil</a>
            <?php else: ?>
                <a class="button quiet" href="/connexion">Connexion</a>
                <a class="button primary" href="/inscription">Créer un compte</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
