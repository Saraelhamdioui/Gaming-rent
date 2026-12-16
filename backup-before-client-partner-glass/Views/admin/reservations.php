<table class="page-table">
    <tr><th>#</th><th>Objet</th><th>Période</th><th>Statut</th><th>Détails</th></tr>
    <?php foreach ($admin->reservations() as $row): ?>
    <tr>
        <td><?= (int) $row['id'] ?></td><td><?= e($row['objet']) ?></td>
        <td><?= e($row['date_debut']) ?> → <?= e($row['date_fin']) ?></td><td><span class="adm-badge <?= e($row['statut']) ?>"><?= e(ucfirst(str_replace('_', ' ', $row['statut']))) ?></span></td>
        <td><details><summary><?= e($row['client']) ?> / <?= e($row['partenaire']) ?></summary>
            <p>Client : <?= e($row['client_email']) ?><br>Partenaire : <?= e($row['partenaire_email']) ?><br>
            Total : <?= e($row['prix_total']) ?> MAD<br>Remise : <?= $row['livraison'] ? 'Livraison, ' . e($row['adresse_livraison']) : 'Retrait' ?></p>
        </details></td>
    </tr>
    <?php endforeach; ?>
</table>
