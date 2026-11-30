<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | Gaming Rent</title>
    <link rel="stylesheet" href="/assets/css/auth.css">
    <script src="/assets/js/login.js" defer></script>
</head>
<body>
<header class="header"><a href="/" class="logo">Gaming<span>Rent</span></a></header>
<main class="auth-container">
    <section class="auth-card">
        <div class="glass-badge">GAMING RENT · COMPTE</div>
        <h1 id="auth-title">Se connecter</h1>
        <p class="subtitle" id="auth-subtitle">Accédez à votre espace.</p>
        <form id="login-form" method="post" action="/api/auth/login">
            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" maxlength="150" autocomplete="username" placeholder="vous@exemple.com" required>
            </div>
            <div class="form-group">
                <label for="mot_de_passe">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" placeholder="Votre mot de passe" required>
            </div>
            <button class="btn-primary" type="submit">Se connecter</button>
            <a href="/mot-de-passe-oublie" class="back-link">Mot de passe oublié ?</a>
            <a href="/inscription" class="back-link">Créer un compte</a>
        </form>
        <!-- Le second formulaire apparaît seulement après validation du mot de passe. -->
        <form id="otp-form" method="post" action="/api/auth/verify-2fa" hidden>
            <div class="form-group">
                <label for="code">Code de vérification à 6 chiffres</label>
                <input id="code" class="code-input" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
            </div>
            <button class="btn-primary" type="submit">Vérifier</button>
            <p><button class="btn-secondary" id="resend" type="button" disabled>Renvoyer le code</button></p>
            <a href="/connexion" class="back-link">Recommencer la connexion</a>
        </form>
        <section id="connected" hidden>
            <p id="welcome"></p>
            <a class="btn-primary" href="/profil">Mon profil</a>
            <p></p>
            <button class="btn-secondary" id="logout" type="button">Se déconnecter</button>
        </section>
        <div id="form-message" role="status" aria-live="polite" hidden></div>
        <a href="/" class="back-link">Retour à l'accueil</a>
    </section>
</main>
<footer class="footer">&copy; <?= date('Y') ?> Gaming Rent</footer>
</body>
</html>
