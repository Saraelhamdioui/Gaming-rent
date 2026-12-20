<?php
declare(strict_types=1);
$user = Auth::requireRole(['client']);
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}
$annonceId = filter_var($_GET['annonce_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$stmt = Database::connection()->prepare(
    'SELECT a.id, a.prix_jour, a.frais_livraison, a.premium_duree,
            a.premium_debut, a.premium_fin,
            a.date_disponibilite, a.heure_disponibilite,
            a.date_fin_disponibilite, a.heure_fin_disponibilite,
            o.nom, o.photo, a.ville
     FROM annonce a JOIN objet o ON o.id = a.objet_id
     WHERE a.id = ? AND a.statut = "active"
       AND (a.date_fin_disponibilite IS NULL
            OR TIMESTAMP(a.date_fin_disponibilite, COALESCE(a.heure_fin_disponibilite, "23:59:59")) >= NOW())'
);
$stmt->execute([$annonceId]);
$annonce = $stmt->fetch();
if (!$annonce) {
    http_response_code(404);
    exit('Annonce introuvable.');
}
$minDate = max(date('Y-m-d'), $annonce['date_disponibilite']);
$maxDate = $annonce['date_fin_disponibilite'];
$discountPercentage = PremiumPricing::discountPercentage(
    $annonce['premium_duree'] !== null ? (int) $annonce['premium_duree'] : null,
    $annonce['premium_debut'],
    $annonce['premium_fin']
);
$discountedDailyPrice = PremiumPricing::discountedPriceCents(
    (float) $annonce['prix_jour'],
    $discountPercentage
) / 100;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-base" content="<?= htmlspecialchars($baseUrl, ENT_QUOTES) ?>">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES) ?>">
    <title>Réserver | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/reservation.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/site-header-glass.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/glass.css">
    <script defer src="<?= $baseUrl ?>/assets/js/glass.js"></script>
    <script src="<?= $baseUrl ?>/assets/js/reservations.js" defer></script>
</head>
<body>
<?php require __DIR__ . '/../partials/navbar.php'; ?>
<main class="shell p3-page">
    <a href="<?= $baseUrl ?>/annonces">← Retour au catalogue</a>
    <section class="p3-panel">
        <p class="p3-kicker">NOUVELLE LOCATION</p>
        <h1>Réserver un objet</h1>
        <h2><?= htmlspecialchars($annonce['nom']) ?></h2>
        <p><?= htmlspecialchars($annonce['ville']) ?> ·
            <?php if ($discountPercentage > 0): ?>
                <del><?= number_format((float) $annonce['prix_jour'], 2, ',', ' ') ?> DH / jour</del>
                <strong><?= number_format($discountedDailyPrice, 2, ',', ' ') ?> DH / jour</strong>
                <span>(-<?= $discountPercentage ?>% Premium)</span>
            <?php else: ?>
                <?= number_format((float) $annonce['prix_jour'], 2, ',', ' ') ?> DH / jour
            <?php endif; ?>
        </p>
        <p>
            Disponible à partir du <?= htmlspecialchars($annonce['date_disponibilite'], ENT_QUOTES) ?>
            <?php if ($annonce['date_fin_disponibilite']): ?>
                jusqu'au <?= htmlspecialchars($annonce['date_fin_disponibilite'], ENT_QUOTES) ?>
            <?php endif; ?>
        </p>
        <p>Une question avant de réserver ?
            <a class="button outline" href="<?= $baseUrl ?>/espace?annonce_id=<?= (int) $annonce['id'] ?>#messages">
                Contacter le partenaire
            </a>
        </p>
        <form id="reservation-form"
              data-annonce="<?= (int) $annonce['id'] ?>"
              data-daily-price="<?= htmlspecialchars((string) $annonce['prix_jour'], ENT_QUOTES) ?>"
              data-discount-percentage="<?= $discountPercentage ?>"
              data-delivery-fee="<?= htmlspecialchars((string) $annonce['frais_livraison'], ENT_QUOTES) ?>"
              data-availability-start-date="<?= htmlspecialchars($annonce['date_disponibilite'], ENT_QUOTES) ?>"
              data-availability-end-date="<?= htmlspecialchars((string) $annonce['date_fin_disponibilite'], ENT_QUOTES) ?>">
            <p>Durée maximale de location : 3 jours (1, 2 ou 3 jours possibles).</p>
            <label>Date de début
                <input type="date" name="date_debut" min="<?= htmlspecialchars($minDate, ENT_QUOTES) ?>"
                    <?= $maxDate ? 'max="' . htmlspecialchars($maxDate, ENT_QUOTES) . '"' : '' ?> required>
            </label>
            <label>Date de fin
                <input type="date" name="date_fin" min="<?= htmlspecialchars($minDate, ENT_QUOTES) ?>"
                    <?= $maxDate ? 'max="' . htmlspecialchars($maxDate, ENT_QUOTES) . '"' : '' ?> required>
            </label>
            <label class="p3-check"><input type="radio" name="livraison" value="0" checked> Retrait sur place</label>
            <label class="p3-check">
                <input type="radio" name="livraison" value="1">
                Livraison à domicile
                (<?= number_format((float) $annonce['frais_livraison'], 2, ',', ' ') ?> MAD, une seule fois)
            </label>
            <fieldset id="delivery-address">
                <legend>Adresse de livraison</legend>
                <label>Ville
                    <select name="ville_livraison">
                        <option value="">Choisir une ville...</option>
                        <?php foreach (Ville::names() as $ville): ?>
                            <option value="<?= htmlspecialchars($ville, ENT_QUOTES) ?>" data-postal-code="<?= htmlspecialchars((string) Ville::postalCode($ville), ENT_QUOTES) ?>">
                                <?= htmlspecialchars($ville) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Code postal
                    <input type="text" name="code_postal" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" readonly placeholder="Sélectionnez une ville">
                </label>
                <label>Adresse
                    <input type="text" name="adresse_livraison" maxlength="255" placeholder="N°, rue, quartier, immeuble...">
                </label>
            </fieldset>
            <p>La demande sera annulée automatiquement si le partenaire ne la confirme pas sous 24 heures.</p>
            <p id="reservation-price-estimate" role="status" aria-live="polite"></p>
            <button class="button primary" type="submit">Envoyer la réservation</button>
            <p id="reservation-message" role="status"></p>
        </form>
    </section>
</main>
</body>
</html>
