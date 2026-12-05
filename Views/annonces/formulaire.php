
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token"
          content="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">

    <title>Annonce | Gaming Rent</title>

    <link rel="stylesheet" href="/assets/css/home.css">
    <link rel="stylesheet" href="/assets/css/annonces.css">

    <script src="/assets/js/common.js" defer></script>
    <script src="/assets/js/annonce-form.js" defer></script>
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

        <span></span>

        <!-- Date de disponibilité -->
        <label class="field">
            Disponible à partir du *
            <input
                type="date"
                name="date_disponibilite"
                required
            >
        </label>

        <!-- Date de fin -->
        <label class="field">
            Jusqu'au (facultatif)
            <input
                type="date"
                name="date_fin_disponibilite"
            >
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
                href="/mes-annonces"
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
