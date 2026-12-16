<table class="page-table">
    <tr><th>Annonce</th><th>Ville et prix</th><th>État</th><th>Action</th></tr>
    <?php foreach ($admin->announcements() as $row): ?>
    <tr>
        <td><details><summary><?= e($row['objet']) ?> · <?= e($row['partenaire']) ?></summary><p><?= e($row['description']) ?></p></details></td>
        <td><?= e($row['ville']) ?> · <?= e($row['prix_jour']) ?> MAD</td>
        <td><span class="adm-badge <?= $row['bloquee'] ? 'bloquee' : e($row['statut']) ?>"><?= $row['bloquee'] ? 'Bloquée' : e(ucfirst($row['statut'])) ?></span></td>
        <td><?php $row['bloquee']
            ? actionButton('annonce_block', (int) $row['id'], 'Débloquer', '0')
            : actionButton('annonce_block', (int) $row['id'], 'Bloquer', '1', 'Bloquer cette annonce ?'); ?></td>
    </tr>
    <?php endforeach; ?>
</table>
