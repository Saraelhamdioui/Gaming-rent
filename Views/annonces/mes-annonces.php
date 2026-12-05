
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="csrf-token"
        content="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>"
    >

    <title>Mes annonces | Gaming Rent</title>

    <link rel="stylesheet" href="/assets/css/home.css">
    <link rel="stylesheet" href="/assets/css/annonces.css">

    <script src="/assets/js/common.js" defer></script>
    <script src="/assets/js/mes-annonces.js" defer></script>
</head>

<body>

<?php require __DIR__ . '/../partials/navbar.php'; ?>

<main class="shell page">

    <!-- En-tête -->
    <div class="page-head">

        <div>
            <h1>Mes annonces</h1>

            <p class="meta">
                Gérez vos annonces de location Gaming Rent.
            </p>
        </div>

        <a
            class="button primary"
            href="/annonce/formulaire"
        >
            + Nouvelle annonce
        </a>

    </div>

    <!-- Message d'erreur ou de confirmation -->
    <p
        id="message"
        class="message"
        role="status"
        aria-live="polite"
        hidden
    ></p>

    <!-- Liste des annonces -->
    <section>

        <div id="annonces" class="card-grid">

            <!-- Les annonces seront affichées ici par JavaScript -->

        </div>

    </section>

</main>

<!-- Pied de page -->
<footer class="site-footer">

    <div class="shell footer-inner">

        <span>
            © <?= date('Y') ?> Gaming Rent
        </span>

        <span>
            Location gaming · Maroc
        </span>

    </div>

</footer>

</body>
</html>
