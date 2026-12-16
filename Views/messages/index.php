<?php
declare(strict_types=1);

$user = Auth::requireRole(['client', 'partenaire']);
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-base" content="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="app-role" content="<?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?>">
    <meta name="app-user-id" content="<?= (int) $user['id'] ?>">
    <title>Messages | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/messaging.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/site-header-glass.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/espace.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/glass.css">
    <script defer src="<?= $baseUrl ?>/assets/js/glass.js"></script>
    <script src="<?= $baseUrl ?>/assets/js/espace.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/messages.js" defer></script>
</head>
<body class="messages-account-body">
<?php require __DIR__ . '/../partials/navbar.php'; ?>
<main class="shell page messages-page">
    <div class="messages-heading">
        <div>
            <p class="messages-eyebrow">ÉCHANGE AVANT RÉSERVATION</p>
            <h1>Messages</h1>
        </div>
    </div>
    <?php require __DIR__ . '/panel.php'; ?>
</main>
</body>
</html>
