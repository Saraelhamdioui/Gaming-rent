
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token"
          content="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="app-base"
          content="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>">

    <title>Annonce | Gaming Rent</title>

    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/annonces.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/site-header-glass.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/glass.css">
    <script defer src="<?= $baseUrl ?>/assets/js/glass.js"></script>

    <script src="<?= $baseUrl ?>/assets/js/common.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/annonce-form.js" defer></script>
</head>

<body>

<?php require __DIR__ . '/../partials/navbar.php'; ?>

<main class="shell page narrow">

    <h1 id="form-title">Nouvelle annonce</h1>

    <form
        id="annonce-form"
        class="panel form-grid"
        enctype="multipart/form-data"
    >

        <!-- Nom de l'objet -->
        <label class="field wide">
            Nom de l'objet *
            <input
                type="text"
                name="objet"
                maxlength="120"
                placeholder="Exemple : PlayStation 5"
                required
            >
        </label>

        <!-- Description -->
        <label class="field wide">
            Description
            <textarea
                name="description"
                maxlength="2000"
                rows="4"
                placeholder="Décrivez votre objet..."
            ></textarea>
        </label>

        <!-- Catégorie -->
        <label class="field">
            Catégorie *
            <select name="categorie_id" required>
                <option value="">Choisir...</option>
            </select>
        </label>

        <!-- Ville -->
        <label class="field">
            Ville *
            <select name="ville" required>
                <option value="">Choisir...</option>
            </select>
        </label>

        <!-- Prix -->
        <label class="field">
            Prix par jour (MAD) *
            <input
                type="number"
                name="prix_jour"
                min="0.01"
                max="999999.99"
                step="0.01"
                placeholder="Exemple : 150"
                required
            >
        </label>

        <label class="field">
            Tarif fixe de livraison (MAD)
            <input
                type="number"
                name="frais_livraison"
                min="0"
                max="999999.99"
                step="0.01"
                value="0"
                placeholder="Exemple : 30"
            >
            <small>Facturé une seule fois si le client choisit la livraison à domicile.</small>
        </label>

        <!-- Date de disponibilité -->
        <label class="field">
            Disponible à partir du *
            <input
                type="date"
                name="date_disponibilite"
                required
            >
        </label>

        <label class="field">
            Heure de début (facultative)
            <input type="time" name="heure_disponibilite" step="1">
        </label>

        <!-- Date de fin -->
        <label class="field">
            Jusqu'au (facultatif)
            <input
                type="date"
                name="date_fin_disponibilite"
            >
        </label>

        <label class="field">
            Heure de fin (facultative)
            <input type="time" name="heure_fin_disponibilite" step="1">
        </label>

        <div class="field wide announcement-type">
            <span>Type d'annonce *</span>
            <div class="announcement-type-options">
                <label class="announcement-type-option">
                    <input type="radio" name="type_annonce" value="normal" checked>
                    <span><strong>Normale</strong><small>Annonce classique dans le catalogue</small></span>
                </label>
                <label class="announcement-type-option">
                    <input type="radio" name="type_annonce" value="premium">
                    <span><strong>Premium</strong><small>Mise en avant pendant une durée choisie</small></span>
                </label>
            </div>
            <small id="announcement-type-note">Vous pourrez choisir une durée pour une annonce Premium.</small>
        </div>

        <label id="premium-duration-field" class="field wide" hidden>
            Durée de mise en avant Premium
            <select name="duree_premium">
                <option value="7">7 jours — réduction client de 10 %</option>
                <option value="15">15 jours — réduction client de 15 %</option>
                <option value="30">30 jours — réduction client de 20 %</option>
            </select>
        </label>

        <!-- Photos -->
        <label class="field wide">
            Photos (JPG, PNG ou WebP, 2 Mo maximum par photo)
            <input
                type="file"
                name="photos[]"
                accept="image/jpeg,image/png,image/webp"
                multiple
            >
        </label>

        <!-- Aperçu des photos -->
        <div
            id="photo-list"
            class="photo-grid wide"
        ></div>

        <!-- Messages -->
        <p
            id="message"
            class="message wide"
            role="status"
            aria-live="polite"
            hidden
        ></p>

        <!-- Actions -->
        <div class="actions wide">

            <button
                class="button primary"
                type="submit"
            >
                Enregistrer
            </button>

            <a
                class="button outline"
                href="<?= $baseUrl ?>/mes-annonces"
            >
                Annuler
            </a>

        </div>

    </form>

</main>

<footer class="site-footer">
    <div class="shell footer-inner">
        <span>© <?= date('Y') ?> Gaming Rent</span>
        <span>Location gaming · Maroc</span>
    </div>
</footer>

</body>
</html>
