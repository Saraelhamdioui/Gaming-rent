<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>Récupération du compte | Gaming Rent</title>
    <link rel="stylesheet" href="/assets/css/auth.css">
    <script src="/assets/js/password.js" defer></script>
</head>
<body>
<header class="header"><a href="/" class="logo">Gaming<span>Rent</span></a></header>
<main class="auth-container">
    <section class="auth-card">
        <div class="glass-badge">GAMING RENT · SÉCURITÉ</div>
        <h1 id="password-title">Mot de passe oublié ?</h1>
        <p class="subtitle" id="password-subtitle">Recevez un lien de récupération par e-mail.</p>
        <form id="forgot-password-form" method="post" action="/api/auth/forgot-password" hidden>
            <div class="form-group"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" maxlength="150" autocomplete="email" required></div>
            <button type="submit" class="btn-primary">Envoyer le lien</button>
        </form>
        <form id="reset-password-form" method="post" action="/api/auth/reset-password" hidden>
            <div class="form-group"><label for="new-password">Nouveau mot de passe</label><input id="new-password" name="mot_de_passe" type="password" minlength="8" autocomplete="new-password" required></div>
            <div class="form-group"><label for="confirm-password">Confirmation</label><input id="confirm-password" name="confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
            <button type="submit" class="btn-primary">Réinitialiser</button>
        </form>
        <noscript>Activez JavaScript pour récupérer votre compte.</noscript>
        <div id="password-message" role="status" aria-live="polite" hidden></div>
        <a href="/connexion" class="back-link">Retour à la connexion</a>
    </section>
</main>
<footer class="footer">&copy; <?= date('Y') ?> Gaming Rent</footer>
</body>
</html>
