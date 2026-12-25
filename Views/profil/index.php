<?php
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="app-base" content="<?= htmlspecialchars($baseUrl, ENT_QUOTES) ?>">
    <title>Mon profil | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/auth.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/glass.css">
    <script defer src="<?= $baseUrl ?>/assets/js/glass.js"></script>
    <script src="<?= $baseUrl ?>/assets/js/profil.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/password.js" defer></script>
</head>
<body>
<header class="header"><a href="<?= $baseUrl ?>/" class="logo">Gaming<span>Rent</span></a></header>
<main class="auth-container">
    <section class="auth-card">
        <div class="glass-badge">GAMING RENT · MON ESPACE</div>
        <h1>Mon profil</h1>
        <p class="subtitle" id="profile-role">Chargement du compte...</p>
        <form id="profile-form" hidden>
            <div class="form-row">
                <div class="form-group">
                    <label for="nom">Nom *</label>
                    <input id="nom" name="nom" maxlength="80" autocomplete="family-name" required>
                </div>
                <div class="form-group">
                    <label for="prenom">Prénom *</label>
                    <input id="prenom" name="prenom" maxlength="80" autocomplete="given-name" required>
                </div>
            </div>
            <div class="form-group">
                <label for="surnom">Surnom *</label>
                <input id="surnom" name="surnom" maxlength="50" autocomplete="nickname" required>
            </div>
            <div class="form-group">
                <label for="email">Adresse e-mail (non modifiable)</label>
                <input id="email" type="email" readonly>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="telephone">Téléphone</label>
                    <input id="telephone" name="telephone" type="tel" maxlength="20" autocomplete="tel">
                </div>
                <div class="form-group">
                    <label for="ville">Ville</label>
                    <input id="ville" name="ville" maxlength="80" autocomplete="address-level2">
                </div>
            </div>
            <div class="form-group">
                <label for="adresse">Adresse</label>
                <input id="adresse" name="adresse" maxlength="255" autocomplete="street-address">
            </div>

            <button class="btn-primary" type="submit">Enregistrer les modifications</button>
        </form>
        <div id="form-message" role="status" aria-live="polite" hidden></div>
        <details style="margin-top:24px">
            <summary style="cursor:pointer;font-weight:700">Modifier mon mot de passe</summary>
            <form id="change-password-form" style="margin-top:16px" method="post" action="/api/auth/change-password">
                <div class="form-group"><label for="old-password">Mot de passe actuel</label><input id="old-password" name="ancien_mot_de_passe" type="password" autocomplete="current-password" required></div>
                <div class="form-group"><label for="new-password">Nouveau mot de passe</label><input id="new-password" name="mot_de_passe" type="password" minlength="8" autocomplete="new-password" required></div>
                <div class="form-group"><label for="confirm-password">Confirmation</label><input id="confirm-password" name="confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
                <button class="btn-secondary" type="submit">Modifier le mot de passe</button>
                <p id="password-message" role="status" aria-live="polite" hidden></p>
            </form>
        </details>
        <?php if ((Auth::user()['role'] ?? '') !== 'admin'): ?>
        <a href="<?= $baseUrl ?>/mes-reservations" class="back-link">Mes réservations</a>
        <?php endif; ?>
        <a href="<?= $baseUrl ?>/connexion" class="back-link">Retour à mon compte</a>
    </section>
</main>
<footer class="footer">&copy; <?= date('Y') ?> Gaming Rent</footer>
</body>
</html>