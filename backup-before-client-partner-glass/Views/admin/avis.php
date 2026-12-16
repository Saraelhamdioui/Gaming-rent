<table class="page-table">
    <tr><th>Auteur et cible</th><th>Note et commentaire</th><th>État</th><th>Action</th></tr>
    <?php foreach ($reviews->all() as $row): ?>
    <tr>
        <td><?= e($row['auteur']) ?> → <?= e($row['cible']) ?> (réservation <?= (int) $row['reservation_id'] ?>)</td>
        <td><?= (int) $row['note'] ?>/5 · <?= e($row['commentaire']) ?></td>
        <td><?= $row['masque'] ? 'Masqué' : ($row['visible'] ? 'Publié' : 'En attente') ?></td>
        <td><?php $row['masque']
            ? actionButton('review_hide', (int) $row['id'], 'Rétablir', '0')
            : actionButton('review_hide', (int) $row['id'], 'Masquer', '1', 'Masquer cet avis ?'); ?></td>
    </tr>
    <?php endforeach; ?>
</table>
