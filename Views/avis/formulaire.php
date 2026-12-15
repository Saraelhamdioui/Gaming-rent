<?php
declare(strict_types=1);
require_once __DIR__ . '/../partials/page.php';

$user = Auth::requireRole(['client', 'partenaire']);
$reviews = new Evaluation(Database::connection());
$id = (int) ($_GET['reservation'] ?? 0);
$error = null;
$submittedReviews = (array) ($_POST['avis'] ?? []);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    try {
        $reviews->submit($id, (int) $user['id'], $submittedReviews);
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
$isClient = $user['role'] === 'client';
$labels = [
    'objet' => ($isClient ? 'L’objet « ' : 'L’objet reçu « ') . $context['objet'] . ' »',
    'partenaire' => 'Le partenaire ' . $context['partenaire'],
    'client' => 'Le client ' . $context['client'],
];
$ratingLabels = [
    'objet' => 'État de l’objet reçu « ' . $context['objet'] . ' »',
    'partenaire' => 'Sympathie du partenaire',
    'client' => 'Sympathie du client',
];
$commentLabels = [
    'objet' => ($isClient ? 'Commentaire sur « ' : 'Commentaire sur l’objet reçu « ') . $context['objet'] . ' »',
    'partenaire' => 'Commentaire sur le partenaire',
    'client' => 'Commentaire sur le client',
];

pageStart($isClient ? 'Évaluer votre expérience' : 'Évaluer le client', $user);
?>
<section class="space-section evaluation-section">
    <header class="evaluation-heading">
        <h1><?= $isClient ? 'Évaluer votre expérience' : 'Évaluer le client' ?></h1>
        <p>Location de <?= e($context['objet']) ?> · du <?= date('d/m/Y', strtotime($context['date_debut'])) ?> au <?= date('d/m/Y', strtotime($context['date_fin'])) ?></p>
    </header>
    <?php flash($error); ?>
    <?php if ($context['deja_evalue']): ?>
        <div class="space-empty">Votre évaluation est enregistrée. Elle est publiée quand les deux parties ont répondu, ou une semaine après la fin de la location.</div>
    <?php elseif (!$context['terminee']): ?>
        <div class="space-empty">L’évaluation sera possible après la fin de la location.</div>
    <?php else: ?>
        <form method="post" class="evaluation-form">
            <?= csrfField() ?>
            <div class="evaluation-grid <?= count($context['cibles']) === 1 ? 'is-single' : '' ?>">
                <?php foreach ($context['cibles'] as $target): ?>
                    <?php
                    $ratingData = $submittedReviews[$target] ?? [];
                    $ratingData = is_array($ratingData) ? $ratingData : [];
                    $selectedNote = (int) ($ratingData['note'] ?? 0);
                    $comment = is_string($ratingData['commentaire'] ?? null)
                        ? $ratingData['commentaire']
                        : '';
                    ?>
                    <div class="evaluation-card" role="group" aria-label="<?= e($labels[$target]) ?>">
                        <div class="evaluation-rating">
                            <span class="evaluation-label"><?= e($ratingLabels[$target]) ?></span>
                            <div class="evaluation-stars" role="radiogroup" aria-label="<?= e($labels[$target]) ?>">
                                <?php for ($n = 5; $n >= 1; $n--): ?>
                                    <?php $starId = 'evaluation-' . $target . '-' . $n; ?>
                                    <input
                                        id="<?= e($starId) ?>"
                                        type="radio"
                                        name="avis[<?= e($target) ?>][note]"
                                        value="<?= $n ?>"
                                        aria-label="<?= $n ?> sur 5"
                                        <?= $selectedNote === $n ? 'checked' : '' ?>
                                        required
                                    >
                                    <label for="<?= e($starId) ?>" aria-hidden="true" title="<?= $n ?> sur 5">★</label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <label class="evaluation-comment">
                            <span><?= e($commentLabels[$target]) ?> <span class="evaluation-optional">(facultatif)</span></span>
                            <textarea name="avis[<?= e($target) ?>][commentaire]" maxlength="1000" rows="3" placeholder="Partagez votre expérience..."><?= e($comment) ?></textarea>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="page-btn evaluation-submit" type="submit">Soumettre mon avis</button>
        </form>
    <?php endif; ?>
</section>
<?php pageEnd();
