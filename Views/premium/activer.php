<?php
declare(strict_types=1);

$user = Auth::requireRole(['partenaire']);
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}
$annonces = (new PremiumService(Database::connection()))->forPartner((int) $user['id']);
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-base" content="<?= htmlspecialchars($baseUrl, ENT_QUOTES) ?>">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES) ?>">
    <title>Annonces Premium | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/reservation.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/site-header-glass.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/glass.css">
    <script defer src="<?= $baseUrl ?>/assets/js/glass.js"></script>
    <script src="<?= $baseUrl ?>/assets/js/premium.js" defer></script>
</head>
<body>
<?php require __DIR__ . '/../partials/navbar.php'; ?>
<main class="shell p3-page">
    <section class="p3-panel">
        <p class="p3-kicker">ESPACE PARTENAIRE</p>
        <h1>Mettre une annonce en Premium</h1>
        <p>Choisissez une durée de 7, 15 ou 30 jours. Une nouvelle activation prolonge la période Premium en cours.</p>
        <p id="premium-message" role="status" aria-live="polite"></p>

        <?php if ($annonces === []): ?>
            <p>Vous n’avez pas d’annonce active à mettre en Premium.</p>
        <?php else: ?>
            <?php foreach ($annonces as $annonce): ?>
                <article class="p3-reservation-card">
                    <h2><?= htmlspecialchars($annonce['nom'], ENT_QUOTES) ?></h2>
                    <p><?= htmlspecialchars($annonce['ville'], ENT_QUOTES) ?>
                        · <?= number_format((float) $annonce['prix_jour'], 2, ',', ' ') ?> DH / jour</p>
                    <?php if ($annonce['premium_fin'] !== null && $annonce['premium_fin'] >= $today): ?>
                        <p class="p3-status premium-status">
                            <?php if (isset([7 => 10, 15 => 15, 30 => 20][(int) $annonce['premium_duree']])): ?>
                                Premium <?= (int) $annonce['premium_duree'] ?> jours, réduction client de
                                <?= [7 => 10, 15 => 15, 30 => 20][(int) $annonce['premium_duree']] ?> %,
                            <?php else: ?>
                                Premium actif,
                            <?php endif; ?>
                            jusqu’au <?= htmlspecialchars($annonce['premium_fin'], ENT_QUOTES) ?>
                        </p>
                    <?php else: ?>
                        <p class="premium-status">Cette annonce n’est pas actuellement Premium.</p>
                    <?php endif; ?>
                    <form class="premium-form" data-annonce="<?= (int) $annonce['annonce_id'] ?>">
                        <label for="premium-duration-<?= (int) $annonce['annonce_id'] ?>">Durée Premium</label>
                        <select class="premium-native-duration" id="premium-duration-<?= (int) $annonce['annonce_id'] ?>" name="duree" data-native-select required>
                            <option value="7">7 jours — réduction client de 10 %</option>
                            <option value="15">15 jours — réduction client de 15 %</option>
                            <option value="30">30 jours — réduction client de 20 %</option>
                        </select>
                        <details class="premium-duration-picker">
                            <summary>
                                <span class="premium-duration-value">7 jours — réduction client de 10 %</span>
                                <span aria-hidden="true">⌃</span>
                            </summary>
                            <div class="premium-duration-options" role="listbox">
                                <button type="button" class="is-selected" data-duration="7" role="option" aria-selected="true">7 jours — réduction client de 10 %</button>
                                <button type="button" data-duration="15" role="option" aria-selected="false">15 jours — réduction client de 15 %</button>
                                <button type="button" data-duration="30" role="option" aria-selected="false">30 jours — réduction client de 20 %</button>
                            </div>
                        </details>
                        <button class="button primary" type="submit">Activer le Premium</button>
                    </form>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
</body>
</html>