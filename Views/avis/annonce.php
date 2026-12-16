<?php
declare(strict_types=1);
require_once __DIR__ . '/../partials/page.php';

$subject = (new Evaluation(Database::connection()))->forAnnouncement((int) ($_GET['id'] ?? 0));
if ($subject === null) {
    http_response_code(404);
    exit('Annonce introuvable.');
}
$average = static fn(array $list): string => $list === []
    ? 'aucune note'
    : number_format(array_sum(array_column($list, 'note')) / count($list), 1, ',', ' ') . ' / 5 (' . count($list) . ' avis)';

// Fiche affichée à gauche (photo, prix, réservation) : mêmes données que la carte du catalogue.
$annonce = (new Annonce(Database::connection()))->findById((int) ($_GET['id'] ?? 0));
$user = Auth::user();
$money = static fn(mixed $value): string => rtrim(rtrim(number_format((float) $value, 2, ',', ' '), '0'), ',') . ' DH / jour';
$discount = (int) ($annonce['remise_pourcentage'] ?? 0);
$finalPrice = $annonce ? round((float) $annonce['prix_jour'] * (100 - $discount)) / 100 : 0;

// Caractéristiques affichées sous la description (mêmes règles que le catalogue).
$features = [];
if ($annonce) {
    $day = static fn(string $date, ?string $time): string => date('d/m/Y', strtotime($date)) . ($time ? ' à ' . substr($time, 0, 5) : '');
    $from = $day($annonce['date_disponibilite'], $annonce['heure_disponibilite']);
    $fee = (float) $annonce['frais_livraison'];
    $features = [
        'Ville' => $annonce['ville'],
        'Disponibilité' => $annonce['date_fin_disponibilite']
            ? 'Du ' . $from . ' au ' . $day($annonce['date_fin_disponibilite'], $annonce['heure_fin_disponibilite'])
            : 'À partir du ' . $from,
        'Livraison' => $fee > 0
            ? 'À domicile : ' . rtrim(rtrim(number_format($fee, 2, ',', ' '), '0'), ',') . ' MAD / réservation'
            : 'Retrait sur place gratuit',
        'Partenaire' => $subject['partenaire'],
        'Note de l’objet' => $average($subject['avis_objet']),
    ];
    if ((int) $annonce['est_premium'] === 1) {
        $features['Offre'] = 'Premium' . ($discount > 0 ? ' · -' . $discount . ' %' : '');
    }
}

pageStart('Notes et avis', $user);
?>
<link rel="stylesheet" href="<?= e(baseUrl()) ?>/assets/css/annonce-detail.css">
<div class="annonce-detail">
<?php if ($annonce): ?>
    <aside class="annonce-card annonce-detail-card<?= (int) $annonce['est_premium'] === 1 ? ' is-premium' : '' ?>" aria-label="<?= e($annonce['nom']) ?>">
        <div class="annonce-detail-photo">
            <?php if (!empty($annonce['photo'])): ?>
                <img src="<?= e($annonce['photo']) ?>" alt="<?= e($annonce['nom']) ?>">
            <?php else: ?>
                <div class="photo-empty">Pas de photo</div>
            <?php endif; ?>
            <?php if ((int) $annonce['est_premium'] === 1): ?><span class="annonce-detail-badge">★ Premium</span><?php endif; ?>
        </div>
        <div class="annonce-detail-body">
            <div class="annonce-detail-head">
                <h1><?= e($annonce['nom']) ?></h1>
                <span class="annonce-detail-cat"><?= e($annonce['categorie']) ?></span>
            </div>
            <p class="annonce-detail-desc"><?= !empty(trim((string) $annonce['description'])) ? nl2br(e($annonce['description'])) : 'Aucune description fournie.' ?></p>
            <dl class="annonce-detail-features">
                <?php foreach ($features as $label => $value): ?>
                    <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
                <?php endforeach; ?>
            </dl>
            <div class="annonce-detail-buy">
                <?php if ($discount > 0): ?>
                    <div class="price is-discounted">
                        <del><?= e($money($annonce['prix_jour'])) ?></del>
                        <strong><?= e($money($finalPrice)) ?></strong>
                        <span>-<?= $discount ?>% avec Premium</span>
                    </div>
                <?php else: ?>
                    <div class="price"><?= e($money($annonce['prix_jour'])) ?></div>
                <?php endif; ?>
                <?php // Bouton réservé aux utilisateurs connectés ayant le rôle client. ?>
                <?php if ($user !== null && $user['role'] === 'client'): ?>
                <a class="button primary annonce-detail-reserve" href="<?= e(baseUrl()) ?>/reserver?annonce_id=<?= (int) $annonce['annonce_id'] ?>"><span>Réserver</span><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
                <?php endif; ?>
            </div>
        </div>
    </aside>
<?php endif; ?>
    <div class="annonce-detail-reviews">
<?php foreach (['objet' => $subject['objet'], 'partenaire' => 'Partenaire ' . $subject['partenaire']] as $target => $title): ?>
<section class="space-section">
    <h2><?= e($title) ?> · <?= $average($subject['avis_' . $target]) ?></h2>
    <?php reviewList($subject['avis_' . $target]); ?>
</section>
<?php endforeach; ?>
    </div>
</div>
<?php
pageEnd();
