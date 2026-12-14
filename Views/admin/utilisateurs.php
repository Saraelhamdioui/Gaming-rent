<table class="page-table">
    <tr><th>Compte</th><th>Détails et modification</th><th>État</th></tr>
    <?php foreach ($admin->users() as $row): ?>
    <tr>
        <td><strong><?= e($row['surnom']) ?></strong><br><?= e($row['email']) ?><br><?= e($row['role']) ?></td>
        <td><details><summary><?= e($row['prenom'] . ' ' . $row['nom']) ?> · inscrit le <?= date('d/m/Y', strtotime($row['date_inscription'])) ?></summary>
            <form method="post" class="page-form">
                <?= csrfField() ?><input type="hidden" name="action" value="user_update"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                <?php foreach (['prenom' => 'Prénom', 'nom' => 'Nom', 'surnom' => 'Surnom', 'telephone' => 'Téléphone', 'ville' => 'Ville'] as $field => $label): ?>
                    <label><?= $label ?> <input name="<?= $field ?>" value="<?= e($row[$field]) ?>"></label>
                <?php endforeach; ?>
                <button class="page-btn">Enregistrer</button>
            </form></details></td>
        <td><?= $row['actif'] ? 'Actif' : 'Désactivé' ?><br>
            <?php if ($row['role'] !== 'admin') {
                $row['actif']
                    ? actionButton('user_active', (int) $row['id'], 'Désactiver', '0', 'Désactiver ce compte ?')
                    : actionButton('user_active', (int) $row['id'], 'Activer', '1');
            } ?></td>
    </tr>
    <?php endforeach; ?>
</table>
