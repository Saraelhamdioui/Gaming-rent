<?php
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}
// Vidéo d'arrière-plan : identique à la page de connexion.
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
    <title>Inscription | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/auth.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/login.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/inscription.css">
    <script src="<?= $baseUrl ?>/assets/js/auth.js" defer></script>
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
        <h1>GamingRent</h1>
        <p class="subtitle">Rejoignez la communauté Gaming Rent</p>
        <form id="register-form" method="POST" action="<?= $baseUrl ?>/api/auth/register">
            <p class="login-hint">
                <span class="hint-text">[Créez votre compte pour rejoindre l'aventure]</span>
                <span class="hint-emojis" aria-hidden="true"><span>⚔️</span><span>🎮</span><span>🏆</span></span>
            </p>

            <!-- Type de compte -->
            <fieldset class="role-selection">
                <legend>Type de compte</legend>
                <label class="role-option">
                    <input type="radio" name="role" value="client" checked>
                    <span>Client</span>
                </label>
                <label class="role-option">
                    <input type="radio" name="role" value="partenaire">
                    <span>Partenaire</span>
                </label>
            </fieldset>

            <!-- Informations personnelles -->
            <div class="form-row">
                <div class="form-group">
                    <label class="sr-only" for="nom">Nom *</label>
                    <div class="input-icon">
                        <svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input type="text" id="nom" name="nom" maxlength="80" autocomplete="family-name" placeholder="Nom *" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="sr-only" for="prenom">Prénom *</label>
                    <div class="input-icon">
                        <svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input type="text" id="prenom" name="prenom" maxlength="80" autocomplete="given-name" placeholder="Prénom *" required>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="sr-only" for="surnom">Surnom *</label>
                <div class="input-icon">
                    <svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/></svg>
                    <input type="text" id="surnom" name="surnom" maxlength="50" autocomplete="nickname" placeholder="Surnom *" required>
                </div>
            </div>

            <div class="form-group">
                <label class="sr-only" for="email">Adresse e-mail *</label>
                <div class="input-icon">
                    <svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    <input type="email" id="email" name="email" maxlength="150" autocomplete="email" placeholder="Adresse e-mail *" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="sr-only" for="telephone">Téléphone</label>
                    <div class="input-icon">
                        <svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <input type="tel" id="telephone" name="telephone" maxlength="20" autocomplete="tel" placeholder="Téléphone">
                    </div>
                </div>
                <div class="form-group">
                    <label class="sr-only" for="ville">Ville</label>
                    <div class="input-icon">
                        <svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <input type="text" id="ville" name="ville" maxlength="80" autocomplete="address-level2" placeholder="Ville">
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="sr-only" for="adresse">Adresse</label>
                <div class="input-icon">
                    <svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <input type="text" id="adresse" name="adresse" maxlength="255" autocomplete="street-address" placeholder="Adresse">
                </div>
            </div>

            <!-- Sécurité du compte -->
            <div class="form-group">
                <label class="sr-only" for="mot_de_passe">Mot de passe *</label>
                <div class="input-icon password-wrapper">
                    <svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" autocomplete="new-password" placeholder="Mot de passe *" required>
                    <button type="button" class="toggle-password" data-target="mot_de_passe" aria-pressed="false" aria-label="Afficher le mot de passe">Afficher</button>
                </div>
                <small>8 caractères minimum.</small>
            </div>

            <div class="form-group">
                <label class="sr-only" for="confirmation">Confirmer le mot de passe *</label>
                <div class="input-icon password-wrapper">
                    <svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                    <input type="password" id="confirmation" name="confirmation" minlength="8" autocomplete="new-password" placeholder="Confirmer le mot de passe *" required>
                    <button type="button" class="toggle-password" data-target="confirmation" aria-pressed="false" aria-label="Afficher le mot de passe">Afficher</button>
                </div>
            </div>

            <p class="security-info">La vérification en deux étapes est activée automatiquement.</p>

            <button type="submit" id="submit-button" class="btn-primary">S'inscrire</button>
            <p class="signup-line">Déjà un compte ? <a href="<?= $baseUrl ?>/connexion">Se connecter</a></p>
        </form>
        <!-- Messages retournés par l'API -->
        <div id="form-message" role="status" aria-live="polite" hidden></div>
        <a href="<?= $baseUrl ?>/" class="back-link">Retour à l'accueil</a>
    </section>
</main>
<footer class="footer">&copy; <?= date('Y') ?> GamingRent. Tous droits réservés.</footer>
</body>
</html>
