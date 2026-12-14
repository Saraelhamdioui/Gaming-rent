<table class="page-table">
    <?php foreach ($admin->announcements() as $row): ?>
    <tr>
        <td><details><summary><?= e($row['objet']) ?> · <?= e($row['partenaire']) ?></summary><p><?= e($row['description']) ?></p></details></td>
        <td><?= e($row['ville']) ?> · <?= e($row['prix_jour']) ?> MAD</td>
        <td><?= $row['bloquee'] ? 'Bloquée' : e($row['statut']) ?></td>
        <td><?php $row['bloquee']
            ? actionButton('annonce_block', (int) $row['id'], 'Débloquer', '0')
            : actionButton('annonce_block', (int) $row['id'], 'Bloquer', '1', 'Bloquer cette annonce ?'); ?></td>
    </tr>
    <?php endforeach; ?>
</table>
