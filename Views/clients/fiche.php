<?php
declare(strict_types=1);

$user = Auth::requireRole(['client', 'partenaire']);
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

$clientId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$profiles = new FicheClient(Database::connection());
$profile = $clientId && $profiles->canBeViewedBy($clientId, (int) $user['id'], $user['role'])
    ? $profiles->find($clientId)
    : null;
// Même réponse pour une fiche absente ou interdite, afin de ne rien révéler.
if ($profile === null) {
    http_response_code(404);
    exit('Fiche client introuvable.');
}
$reviews = $profiles->publishedReviews($clientId);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fiche client | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/espace.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/glass.css">
    <script defer src="<?= $baseUrl ?>/assets/js/glass.js"></script>
</head>
<body class="space-body">
<header class="space-header">
    <nav class="space-topbar" aria-label="Navigation principale">
        <a class="space-brand" href="<?= $baseUrl ?>/">Game<span>Rent</span></a>
        <a href="<?= $baseUrl ?>/">Accueil</a>
        <a href="<?= $baseUrl ?>/espace">Mon espace</a>
        <span class="space-top-account"><?= $escape($user['surnom']) ?></span>
    </nav>
</header>

<main class="space-layout is-single">
    <div class="space-content">
        <section class="space-section">
            <div class="space-heading">
                <div>
                    <p class="space-eyebrow">FICHE CLIENT</p>
                    <h1><?= $escape($profile['surnom']) ?></h1>
                </div>
            </div>
            <div class="space-stats">
                <div class="space-stat-link">
                    <span>Note moyenne</span>
                    <strong><?= $profile['note_moyenne'] !== null ? number_format((float) $profile['note_moyenne'], 1, ',', ' ') . ' / 5' : '—' ?></strong>
                </div>
                <div class="space-stat-link">
                    <span>Nombre d’avis</span>
                    <strong><?= (int) $profile['nombre_avis'] ?></strong>
                </div>
                <div class="space-stat-link">
                    <span>Objets loués</span>
                    <strong><?= (int) $profile['nombre_objets_loues'] ?></strong>
                </div>
            </div>
        </section>
        <section class="space-section">
            <h2>Avis reçus</h2>
            <?php if ($reviews === []): ?>
                <div class="space-empty">Aucun avis publié pour le moment.</div>
            <?php else: ?>
                <div class="space-review-list">
                    <?php foreach ($reviews as $review): ?>
                        <article>
                            <strong><?= $escape($review['auteur']) ?> · <?= $escape($review['objet']) ?></strong>
                            <span><?= str_repeat('★', (int) $review['note']) ?><?= str_repeat('☆', 5 - (int) $review['note']) ?></span>
                            <p><?= $escape($review['commentaire'] ?? '') ?></p>
                            <time><?= date('d/m/Y', strtotime($review['date_soumission'])) ?></time>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
</body>
</html>
