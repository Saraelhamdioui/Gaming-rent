<?php
declare(strict_types=1);
$user = Auth::requireRole(['client']);
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}
$annonceId = filter_input(INPUT_GET, 'annonce_id', FILTER_VALIDATE_INT) ?: 0;
$stmt = Database::connection()->prepare(
    'SELECT a.id, a.prix_jour, a.frais_livraison,
            a.date_disponibilite, a.date_fin_disponibilite,
            o.nom, o.photo, a.ville
     FROM annonce a JOIN objet o ON o.id = a.objet_id
     WHERE a.id = ? AND a.statut = "active"'
);
$stmt->execute([$annonceId]);
$annonce = $stmt->fetch();
if (!$annonce) {
    http_response_code(404);
    exit('Annonce introuvable.');
}
$minDate = max(date('Y-m-d'), $annonce['date_disponibilite']);
$maxDate = $annonce['date_fin_disponibilite'];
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
        <p><?= htmlspecialchars($annonce['ville']) ?> · <?= number_format((float) $annonce['prix_jour'], 2, ',', ' ') ?> DH / jour</p>
        <p>Une question avant de réserver ?
            <a class="button outline" href="<?= $baseUrl ?>/espace?annonce_id=<?= (int) $annonce['id'] ?>#messages">
                Contacter le partenaire
            </a>
        </p>
        <form id="reservation-form"
              data-annonce="<?= (int) $annonce['id'] ?>"
              data-daily-price="<?= htmlspecialchars((string) $annonce['prix_jour'], ENT_QUOTES) ?>"
              data-delivery-fee="<?= htmlspecialchars((string) $annonce['frais_livraison'], ENT_QUOTES) ?>">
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
            <label id="delivery-address" hidden>Adresse de livraison <input type="text" name="adresse_livraison" maxlength="255"></label>
            <p id="reservation-price-estimate" role="status" aria-live="polite">
                Total estimé : sélectionnez vos dates.
            </p>
            <button class="button primary" type="submit">Envoyer la réservation</button>
            <p id="reservation-message" role="status"></p>
        </form>
    </section>
</main>
</body>
</html>
