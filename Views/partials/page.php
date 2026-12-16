<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(Csrf::token()) . '">';
}

function baseUrl(): string
{
    return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
}

function pageStart(string $title, ?array $user): void
{
    $base = baseUrl();
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $base ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= $base ?>/assets/css/espace.css">
    <link rel="stylesheet" href="<?= $base ?>/assets/css/glass.css">
    <script defer src="<?= $base ?>/assets/js/glass.js"></script>
    <script src="<?= $base ?>/assets/js/confirm.js" defer></script>
</head>
<body class="space-body">
<header class="space-header">
    <nav class="space-topbar" aria-label="Navigation principale">
        <a class="space-brand" href="<?= $base ?>/">Game<span>Rent</span></a>
        <a href="<?= $base ?>/">Accueil</a>
        <?php if ($user && $user['role'] !== 'admin'): ?><a href="<?= $base ?>/espace">Mon espace</a><?php endif; ?>
        <?php if ($user): ?><span class="space-top-account"><?= e($user['surnom']) ?></span><?php endif; ?>
    </nav>
</header>
<main class="space-layout is-single is-wide">
    <div class="space-content">
<?php
}

function pageEnd(): void
{
    echo '</div></main></body></html>';
}

function flash(?string $error = null): void
{
    if ($error !== null) {
        echo '<p class="page-flash is-error" role="alert">' . e($error) . '</p>';
    } elseif (isset($_GET['ok'])) {
        echo '<p class="page-flash" role="status">Enregistré.</p>';
    }
}

// Post/Redirect/Get : évite le double envoi au rechargement.
function redirectDone(string $path): never
{
    header('Location: ' . baseUrl() . '/' . $path . (str_contains($path, '?') ? '&' : '?') . 'ok=1', true, 303);
    exit;
}

function reviewList(array $reviews): void
{
    if ($reviews === []) {
        echo '<div class="space-empty">Aucun avis publié pour le moment.</div>';
        return;
    }
    echo '<div class="space-review-list">';
    foreach ($reviews as $review) {
        $note = (int) $review['note'];
        $comment = $review['commentaire'] !== null && $review['commentaire'] !== ''
            ? e($review['commentaire'])
            : 'Aucun commentaire ajouté.';
        echo '<article><strong>' . e($review['auteur']) . '</strong><span aria-label="Note : '
            . $note . ' sur 5">Note : ' . $note . '/5 · '
            . str_repeat('★', $note) . str_repeat('☆', 5 - $note)
            . '</span><p><strong>Commentaire :</strong> ' . $comment . '</p></article>';
    }
    echo '</div>';
}
