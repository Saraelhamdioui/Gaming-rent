<?php
declare(strict_types=1);
require_once __DIR__ . '/../partials/page.php';

$subject = (new Evaluation(Database::connection()))->forAnnouncement((int) ($_GET['id'] ?? 0));
if ($subject === null) {
    http_response_code(404);
    exit('Annonce introuvable.');
}
$average = static fn(array $list): string => $list === []
    ? 'aucune note'
    : number_format(array_sum(array_column($list, 'note')) / count($list), 1, ',', ' ') . ' / 5 (' . count($list) . ' avis)';

pageStart('Notes et avis', Auth::user());
foreach (['objet' => $subject['objet'], 'partenaire' => 'Partenaire ' . $subject['partenaire']] as $target => $title): ?>
<section class="space-section">
    <h2><?= e($title) ?> · <?= $average($subject['avis_' . $target]) ?></h2>
    <?php reviewList($subject['avis_' . $target]); ?>
</section>
<?php endforeach;
pageEnd();
