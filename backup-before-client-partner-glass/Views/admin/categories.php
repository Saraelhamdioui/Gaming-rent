<form method="post" class="page-inline">
    <?= csrfField() ?><input type="hidden" name="action" value="category_add">
    <input name="nom" required maxlength="80" placeholder="Nouvelle catégorie"><button class="page-btn">Ajouter</button>
</form>
<table class="page-table">
    <tr><th>Catégorie</th><th>Objets</th><th>Action</th></tr>
    <?php foreach ($admin->categories() as $row): ?>
    <tr>
        <td><form method="post" class="page-inline">
            <?= csrfField() ?><input type="hidden" name="action" value="category_update"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <input name="nom" value="<?= e($row['nom']) ?>" required maxlength="80">
            <label><input type="checkbox" name="actif" <?= $row['actif'] ? 'checked' : '' ?>> Active</label>
            <button class="page-btn">Enregistrer</button>
        </form></td>
        <td><?= (int) $row['objets'] ?> objet(s)</td>
        <td><?php if (!$row['objets']) { actionButton('category_delete', (int) $row['id'], 'Supprimer', '', 'Supprimer cette catégorie et les abonnements associés ?'); } ?></td>
    </tr>
    <?php endforeach; ?>
</table>
