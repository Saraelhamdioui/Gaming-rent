<?php
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}
// Vidéo d'arrière-plan : utilise assets/video/login-bg.mp4 si le fichier existe, sinon la vidéo de référence 21st.dev.
$localVideo = '/assets/video/login-bg.mp4';
$videoUrl = is_file(dirname(__DIR__, 2) . $localVideo)
    ? $baseUrl . $localVideo
    : 'https://cdn.21st.dev/assets/mirror/38/38f6c913209f4092ea0643267302c0b4873f6aeb56deeb59ead88c794340e84d.mp4';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="app-base" content="<?= htmlspecialchars($baseUrl, ENT_QUOTES) ?>">
    <title>Connexion | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/auth.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/login.css">
    <script src="<?= $baseUrl ?>/assets/js/login.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/login-ui.js" defer></script>
</head>
<body class="login-page">
<div class="video-bg" aria-hidden="true">
    <video autoplay loop muted playsinline preload="auto" poster="<?= $baseUrl ?>/assets/images/products/gaming-setup.jpg">
        <source src="<?= htmlspecialchars($videoUrl, ENT_QUOTES) ?>" type="video/mp4">
    </video>
</div>
<main class="auth-container">
    <section class="auth-card">
        <h1 id="auth-title">GamingRent</h1>
        <p class="subtitle" id="auth-subtitle">Votre univers gaming vous attend</p>
        <form id="login-form" method="post" action="<?= $baseUrl ?>/api/auth/login">
            <p class="login-hint">
                <span class="hint-text">[Appuyez sur Entrée pour rejoindre l'aventure]</span>
                <span class="hint-emojis" aria-hidden="true"><span>⚔️</span><span>🎮</span><span>🏆</span></span>
            </p>
            <div class="form-group">
                <label class="sr-only" for="email">Adresse e-mail</label>
                <div class="input-icon">
                    <svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    <input type="email" id="email" name="email" maxlength="150" autocomplete="username" placeholder="Adresse e-mail" required>
                </div>
            </div>
            <div class="form-group">
                <label class="sr-only" for="mot_de_passe">Mot de passe</label>
                <div class="input-icon">
                    <svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" placeholder="Mot de passe" required>
                    <button type="button" class="pw-toggle" id="pw-toggle" aria-label="Afficher le mot de passe" aria-controls="mot_de_passe">
                        <svg class="eye-on" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-off" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
                    </button>
                </div>
            </div>
            <div class="login-links">
                <a href="<?= $baseUrl ?>/mot-de-passe-oublie">Mot de passe oublié ?</a>
            </div>
            <button class="btn-primary" type="submit">Se connecter</button>
            <p class="signup-line">Pas encore de compte ? <a href="<?= $baseUrl ?>/inscription">Créer un compte</a></p>
        </form>
        <!-- Le second formulaire apparaît seulement après validation du mot de passe. -->
        <form id="otp-form" method="post" action="<?= $baseUrl ?>/api/auth/verify-2fa" hidden>
            <div class="form-group">
                <label for="code">Code de vérification à 6 chiffres</label>
                <input id="code" class="code-input" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
            </div>
            <button class="btn-primary" type="submit">Vérifier</button>
            <p><button class="btn-secondary" id="resend" type="button" disabled>Renvoyer le code</button></p>
            <a href="<?= $baseUrl ?>/connexion" class="back-link">Recommencer la connexion</a>
        </form>
        <section id="connected" hidden>
            <p id="welcome"></p>
            <a class="btn-primary" href="<?= $baseUrl ?>/profil">Mon profil</a>
            <p></p>
            <button class="btn-secondary" id="logout" type="button">Se déconnecter</button>
        </section>
        <div id="form-message" role="status" aria-live="polite" hidden></div>
        <a href="<?= $baseUrl ?>/" class="back-link">Retour à l'accueil</a>
    </section>
</main>
<footer class="footer">&copy; <?= date('Y') ?> GamingRent. Tous droits réservés.</footer>
</body>
</html>
