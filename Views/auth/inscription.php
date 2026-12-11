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
    <title>Inscription | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/auth.css">
    <script src="<?= $baseUrl ?>/assets/js/auth.js" defer></script>
</head>
<body>

<header class="header">
    <a href="<?= $baseUrl ?>/" class="logo">Gaming<span>Rent</span></a>
</header>

<main class="auth-container">

    <section class="auth-card">

        <h1>Créer un compte</h1>
        <p class="subtitle">Rejoignez la communauté Gaming Rent.</p>

        <form id="register-form" method="POST" action="<?= $baseUrl ?>/api/auth/register">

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
                    <label for="nom">Nom *</label>
                    <input type="text" id="nom" name="nom"
                           maxlength="80" autocomplete="family-name" required>
                </div>

                <div class="form-group">
                    <label for="prenom">Prénom *</label>
                    <input type="text" id="prenom" name="prenom"
                           maxlength="80" autocomplete="given-name" required>
                </div>

            </div>

            <div class="form-group">
                <label for="surnom">Surnom *</label>
                <input type="text" id="surnom" name="surnom"
                       maxlength="50" autocomplete="nickname" required>
            </div>

            <div class="form-group">
                <label for="email">Adresse e-mail *</label>
                <input type="email" id="email" name="email"
                       maxlength="150" autocomplete="email" required>
            </div>

            <div class="form-row">

                <div class="form-group">
                    <label for="telephone">Téléphone</label>
                    <input type="tel" id="telephone" name="telephone"
                           maxlength="20" autocomplete="tel"
                           placeholder="0612345678">
                </div>

                <div class="form-group">
                    <label for="ville">Ville</label>
                    <input type="text" id="ville" name="ville"
                           maxlength="80" autocomplete="address-level2">
                </div>

            </div>

            <div class="form-group">
                <label for="adresse">Adresse</label>
                <input type="text" id="adresse" name="adresse"
                       maxlength="255" autocomplete="street-address">
            </div>

            <!-- Sécurité du compte -->
            <div class="form-group">
                <label for="mot_de_passe">Mot de passe *</label>

                <div class="password-wrapper">
                    <input type="password" id="mot_de_passe"
                           name="mot_de_passe" minlength="8"
                           autocomplete="new-password" required>

                    <button type="button" class="toggle-password"
                            data-target="mot_de_passe"
                            aria-pressed="false">
                        Afficher
                    </button>
                </div>

                <small>8 caractères minimum.</small>
            </div>

            <div class="form-group">
                <label for="confirmation">Confirmer le mot de passe *</label>

                <div class="password-wrapper">
                    <input type="password" id="confirmation"
                           name="confirmation" minlength="8"
                           autocomplete="new-password" required>

                    <button type="button" class="toggle-password"
                            data-target="confirmation"
                            aria-pressed="false">
                        Afficher
                    </button>
                </div>
            </div>

            <p class="security-info">
                La vérification en deux étapes est activée automatiquement.
            </p>

            <!-- Messages retournés par l'API -->
            <div id="form-message" role="status"
                 aria-live="polite" hidden></div>

            <button type="submit" id="submit-button" class="btn-primary">
                S'inscrire
            </button>

        </form>

        <a href="<?= $baseUrl ?>/" class="back-link">Retour à l'accueil</a>

    </section>

</main>

<footer class="footer">
    &copy; <?= date('Y') ?> Gaming Rent
</footer>

</body>
</html>