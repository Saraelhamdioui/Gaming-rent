<?php
$baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="app-base" content="<?= htmlspecialchars($baseUrl, ENT_QUOTES) ?>">
    <meta name="app-role" content="<?= htmlspecialchars($user['role'] ?? '', ENT_QUOTES) ?>">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES) ?>">

    <title>Catalogue | Gaming Rent</title>

    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/annonces.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/site-header-glass.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/glass.css">
    <script defer src="<?= $baseUrl ?>/assets/js/glass.js"></script>

    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/map-popup.css">

    <script
        src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        defer
    ></script>

    <script src="<?= $baseUrl ?>/assets/js/common.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/catalogue.js" defer></script>
</head>

<body>

<?php require __DIR__ . '/../partials/navbar.php'; ?>

<main class="shell page">

    <h1>Catalogue des annonces</h1>

    <form id="filters" class="filters">

        <label class="field">
            Recherche
            <input type="search" name="q" placeholder="Nom de l'objet">
        </label>

        <label class="field">
            Catégorie
            <select name="categorie_id"></select>
        </label>

        <label class="field">
            Ville
            <select name="ville"></select>
        </label>

        <label class="field">
            Prix minimum
            <input type="number" name="prix_min" min="0">
        </label>

        <label class="field">
            Prix maximum
            <input type="number" name="prix_max" min="0">
        </label>

        <label class="field">
            Date de début
            <input type="date" name="date_debut">
        </label>

        <label class="field">
            Date de fin
            <input type="date" name="date_fin">
        </label>

        <label class="field">
            Trier par
            <select name="tri">
                <option value="recent">Plus récentes</option>
                <option value="prix_asc">Prix croissant</option>
                <option value="prix_desc">Prix décroissant</option>
            </select>
        </label>

        <div class="filters-actions">
            <button class="button primary" type="submit">
                Rechercher
            </button>
        </div>

    </form>

    <p id="message" class="message" hidden></p>

    <h2 id="results-count">Annonces disponibles</h2>
    <p class="meta catalogue-results-hint">
        La liste affiche les annonces par pages de 20. La carte montre toutes les annonces correspondant aux filtres,
        avec leur prix et leurs dates de disponibilité.
    </p>

    <div class="results">
        <div id="results" class="card-list"></div>
        <div id="map"></div>
    </div>
    <nav id="results-pagination" class="catalogue-pagination" aria-label="Pages du catalogue" hidden></nav>

</main>

<footer class="site-footer">
    <div class="shell footer-inner">
        <span>© <?= date('Y') ?> Gaming Rent</span>
        <span>Location gaming · Maroc</span>
    </div>
</footer>

</body>
</html>
