<table class="page-table">
    <tr><th>Réclamation</th><th>Traitement</th></tr>
    <?php foreach ($complaints->all() as $row): ?>
    <tr>
        <td><strong><?= e($row['sujet']) ?></strong><br><?= e($row['auteur']) ?><?= $row['reservation_id'] ? ' · réservation ' . (int) $row['reservation_id'] : '' ?>
            <br><?= e($row['date_creation']) ?><?= $row['date_maj'] ? ' · suivi le ' . e($row['date_maj']) : '' ?><p><?= e($row['message']) ?></p></td>
        <td><form method="post" class="page-form">
            <?= csrfField() ?><input type="hidden" name="action" value="complaint"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <select name="statut">
                <?php foreach (Reclamation::STATUSES as $key => $label): ?><option value="<?= $key ?>" <?= $row['statut'] === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
            </select>
            <textarea name="reponse" maxlength="2000" placeholder="Réponse"><?= e($row['reponse']) ?></textarea>
            <button class="page-btn">Traiter</button>
        </form></td>
    </tr>
    <?php endforeach; ?>
</table>
