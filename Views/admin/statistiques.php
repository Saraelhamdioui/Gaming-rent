<?php
$months = ($_GET['periode'] ?? '') === '12' ? 12 : 6;
$data = $admin->dashboard($months);
$totals = $admin->statistics();
$keys = ['Utilisateurs' => 'utilisateurs', 'Annonces' => 'annonces', 'Réservations' => 'reservations', 'Avis' => 'avis', 'Réclamations' => 'reclamations'];
$labels = array_keys($data['series']['reservation']);
$max = max(1, ...array_values($data['series']['reservation']), ...array_values($data['series']['utilisateur']));
$points = static function (array $values) use ($max): string {
    $out = [];
    foreach (array_values($values) as $i => $v) {
        $out[] = round($i * 600 / (count($values) - 1), 1) . ',' . round(180 - $v / $max * 160, 1);
    }
    return implode(' ', $out);
};
$names = ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'en_cours' => 'En cours', 'terminee' => 'Terminée', 'refusee' => 'Refusée', 'annulee' => 'Annulée', 'expiree' => 'Expirée'];
$count = array_sum($data['statuts']);
?>
<div class="adm-kpis">
    <?php foreach ($totals as $label => $total): ?>
        <a class="adm-panel adm-kpi" href="?section=<?= $keys[$label] ?>"><span><?= e($label) ?><?= $icon($keys[$label]) ?></span><strong><?= (int) $total ?></strong></a>
    <?php endforeach; ?>
</div>
<section class="adm-panel adm-chart">
    <div class="adm-title">
        <h2>Activité mensuelle</h2>
        <nav class="adm-segment" aria-label="Période">
            <?php foreach ([6, 12] as $n): ?><a href="?section=statistiques&amp;periode=<?= $n ?>"<?= $n === $months ? ' aria-current="true"' : '' ?>><?= $n ?> mois</a><?php endforeach; ?>
        </nav>
    </div>
    <p class="adm-legend"><span>Réservations : <?= array_sum($data['series']['reservation']) ?></span><span>Inscriptions : <?= array_sum($data['series']['utilisateur']) ?></span><span>Maximum mensuel : <?= $max ?></span></p>
    <svg viewBox="0 0 600 185" preserveAspectRatio="none" role="img" aria-label="Réservations et inscriptions par mois">
        <path class="grid" d="M0 20H600M0 100H600M0 180H600"/>
        <polygon points="0,180 <?= $points($data['series']['reservation']) ?> 600,180"/>
        <polyline points="<?= $points($data['series']['reservation']) ?>"/>
        <polyline class="alt" points="<?= $points($data['series']['utilisateur']) ?>"/>
    </svg>
    <div class="adm-months"><?php foreach ($labels as $label): ?><span><?= $label ?></span><?php endforeach; ?></div>
</section>
<section class="adm-panel adm-summary">
    <h2>Montant réservé</h2>
    <strong><?= number_format($data['volume'], 2, ',', ' ') ?> MAD</strong>
    <p>Réservations confirmées, en cours et terminées.</p>
    <a href="?section=reclamations">Réclamations à traiter : <?= $data['ouvertes'] ?></a>
</section>
<section class="adm-panel adm-status">
    <h2>Réservations par statut</h2>
    <?php if (!$count): ?><p>Aucune réservation pour le moment.</p><?php endif; ?>
    <?php foreach ($data['statuts'] as $status => $n): ?>
        <label><span><?= e($names[$status] ?? $status) ?></span><span><?= (int) $n ?></span><progress max="<?= $count ?>" value="<?= (int) $n ?>"></progress></label>
    <?php endforeach; ?>
</section>
