<?php
declare(strict_types=1);
require_once __DIR__ . '/../partials/page.php';

$user = Auth::requireRole(['client', 'partenaire']);
$reviews = new Evaluation(Database::connection());
$id = (int) ($_GET['reservation'] ?? 0);
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    try {
        $reviews->submit($id, (int) $user['id'], (array) ($_POST['avis'] ?? []));
        redirectDone('evaluer?reservation=' . $id);
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    }
}
$context = $reviews->context($id, (int) $user['id']);
if ($context === null) {
    http_response_code(404);
    exit('Réservation introuvable.');
}
$labels = ['objet' => 'L’objet « ' . $context['objet'] . ' »', 'partenaire' => 'Le partenaire ' . $context['partenaire'], 'client' => 'Le client ' . $context['client']];

pageStart('Évaluer une location', $user);
?>
<section class="space-section">
    <h1>Évaluer la location de <?= e($context['objet']) ?></h1>
    <p>Du <?= date('d/m/Y', strtotime($context['date_debut'])) ?> au <?= date('d/m/Y', strtotime($context['date_fin'])) ?></p>
    <?php flash($error); ?>
    <?php if ($context['deja_evalue']): ?>
        <div class="space-empty">Votre évaluation est enregistrée. Elle est publiée quand les deux parties ont répondu, ou une semaine après la fin de la location.</div>
    <?php elseif (!$context['terminee']): ?>
        <div class="space-empty">L’évaluation sera possible après la fin de la location.</div>
    <?php else: ?>
        <form method="post" class="page-form">
            <?= csrfField() ?>
            <?php foreach ($context['cibles'] as $target): ?>
                <fieldset class="page-form">
                    <legend><?= e($labels[$target]) ?></legend>
                    <label>Note
                        <select name="avis[<?= $target ?>][note]" required>
                            <option value="">Choisir</option>
                            <?php for ($n = 5; $n >= 1; $n--): ?><option value="<?= $n ?>"><?= $n ?> / 5</option><?php endfor; ?>
                        </select>
                    </label>
                    <label>Commentaire (facultatif)
                        <textarea name="avis[<?= $target ?>][commentaire]" maxlength="1000" rows="3"></textarea>
                    </label>
                </fieldset>
            <?php endforeach; ?>
            <button class="page-btn" type="submit">Envoyer mon évaluation</button>
        </form>
    <?php endif; ?>
</section>
<?php pageEnd();
