<?php
declare(strict_types=1);

$user = Auth::requireRole(['client', 'partenaire']);
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$espace = new Espace(Database::connection());
$isClient = $user['role'] === 'client';
$avatarInitials = strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1));

if ($isClient) {
    $reservations = $espace->clientReservations((int) $user['id']);
    $notifications = $espace->clientNotifications((int) $user['id']);
    $reviews = $espace->clientReviews((int) $user['id']);
    $alertsEnabled = $espace->clientAlertsEnabled((int) $user['id']);
} else {
    $stats = $espace->partnerStats((int) $user['id']);
    $locations = $espace->partnerRecentReservations((int) $user['id']);
}

$reservationStatus = [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'en_cours' => 'En cours',
    'terminee' => 'Terminée',
    'refusee' => 'Refusée',
    'annulee' => 'Annulée',
];
$deliveryStatus = [
    'a_preparer' => 'À préparer',
    'prete' => 'Prêt pour retrait',
    'en_cours' => 'En livraison',
    'effectuee' => 'Remise effectuée',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-base" content="<?= $escape($baseUrl) ?>">
    <meta name="csrf-token" content="<?= $escape(Csrf::token()) ?>">
    <meta name="app-role" content="<?= $escape($user['role']) ?>">
    <meta name="app-user-id" content="<?= (int) $user['id'] ?>">
    <title>Mon espace | Gaming Rent</title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/home.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/annonces.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/espace.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/messaging.css">
    <script src="<?= $baseUrl ?>/assets/js/espace.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/profil.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/messages.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/password.js" defer></script>
    <?php if (!$isClient): ?>
        <script src="<?= $baseUrl ?>/assets/js/reservations.js" defer></script>
    <?php endif; ?>
</head>
<body class="space-body<?= $isClient ? ' space-client-body' : ' space-partner-body' ?>">
<header class="space-header">
    <nav class="space-topbar" aria-label="Navigation principale">
        <a class="space-brand" href="<?= $baseUrl ?>/">Game<span>Rent</span></a>
        <a href="<?= $baseUrl ?>/">Accueil</a>
        <a href="<?= $baseUrl ?>/#univers">Catégories</a>
        <?php require __DIR__ . '/../partials/space-search.php'; ?>
        <a class="space-bell" href="<?= $isClient ? '#notifications' : $baseUrl . '/mes-avis' ?>" aria-label="Notifications">♧</a>
        <a class="space-top-account" href="#profil">Mon profil</a>
    </nav>
</header>

<main class="space-layout">
    <aside class="space-sidebar">
        <div class="space-avatar" aria-hidden="true"><?= $escape($avatarInitials) ?></div>
        <strong><?= $escape($user['surnom']) ?></strong>
        <span class="space-role"><?= $isClient ? 'Client' : 'Partenaire' ?></span>
        <nav aria-label="Navigation de mon espace">
            <?php if ($isClient): ?>
                <a href="<?= $baseUrl ?>/reclamations">Réclamations</a>
                <a href="#profil" data-client-tab="profil">Mon profil</a>
                <a href="<?= $baseUrl ?>/mes-reservations" data-client-tab="reservations">Mes réservations</a>
                <a href="#messages">Messages</a>
                <a href="#notifications">Mes notifications<?php if (count($notifications) > 0): ?><span class="space-side-count"><?= count($notifications) ?></span><?php endif; ?></a>
                <a href="#avis">Mes avis</a>
                <a href="#parametres" data-client-tab="parametres">Paramètres</a>
            <?php else: ?>
                <a class="is-current" href="<?= $baseUrl ?>/espace">Mon tableau de bord</a>
                <a href="<?= $baseUrl ?>/mes-annonces">Mes annonces</a>
                <a href="<?= $baseUrl ?>/mes-reservations">Mes locations</a>
                <a href="#messages">Messages</a>
                <a href="<?= $baseUrl ?>/mes-avis">Mes avis</a>
                <a href="<?= $baseUrl ?>/reclamations">Réclamations</a>
                <a href="#profil">Mon profil</a>
                <a href="#parametres">Paramètres</a>
            <?php endif; ?>
        </nav>
        <button class="space-logout" id="space-logout" type="button">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>
            <span>Déconnexion</span>
        </button>
    </aside>

    <?php if ($isClient): ?>
        <div class="space-content">
            <section id="reservations" class="space-section" data-client-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">MON ESPACE CLIENT</p>
                        <h1>Mes réservations</h1>
                    </div>
                    <a class="space-text-link" href="<?= $baseUrl ?>/annonces">Découvrir les annonces →</a>
                </div>
                <?php if ($reservations === []): ?>
                    <div class="space-empty">Vous n’avez pas encore de réservation. Découvrez les annonces disponibles.</div>
                <?php else: ?>
                    <div class="space-reservation-list">
                        <?php foreach ($reservations as $reservation): ?>
                            <article class="space-reservation">
                                <?php if (!empty($reservation['photo'])): ?>
                                    <img src="<?= $escape($reservation['photo']) ?>" alt="<?= $escape($reservation['objet']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="space-image-empty" aria-hidden="true">🎮</div>
                                <?php endif; ?>
                                <div class="space-reservation-details">
                                    <strong><?= $escape($reservation['objet']) ?></strong>
                                    <span><?= number_format((float) $reservation['prix_jour'], 0, ',', ' ') ?> MAD / jour</span>
                                    <span>Total : <?= number_format((float) $reservation['prix_total'], 2, ',', ' ') ?> MAD</span>
                                    <?php if ($reservation['livraison'] && (float) $reservation['frais_livraison'] > 0): ?>
                                        <span>Dont <?= number_format((float) $reservation['frais_livraison'], 2, ',', ' ') ?> MAD de livraison</span>
                                    <?php endif; ?>
                                    <span>Du <?= date('d/m/Y', strtotime($reservation['date_debut'])) ?> au <?= date('d/m/Y', strtotime($reservation['date_fin'])) ?></span>
                                    <span><?= $escape($reservation['partenaire']) ?> · <?= $escape($reservation['ville']) ?></span>
                                </div>
                                <span class="space-status status-<?= $escape($reservation['statut']) ?>"><?= $escape($reservationStatus[$reservation['statut']] ?? $reservation['statut']) ?></span>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <a class="space-text-link" href="<?= $baseUrl ?>/mes-reservations">Voir toutes mes réservations →</a>
                <?php endif; ?>
            </section>

            <section id="notifications" class="space-section" data-client-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">ACTUALITÉS DE VOS ANNONCES</p>
                        <h2>Mes notifications</h2>
                        <a class="space-text-link" href="<?= $baseUrl ?>/notifications">Gérer mes abonnements et notifications</a>
                    </div>
                </div>
                <?php if ($notifications === []): ?>
                    <div class="space-empty">Vous n’avez pas de nouvelle notification.</div>
                <?php else: ?>
                    <div class="space-notification-list">
                        <?php foreach ($notifications as $notification): ?>
                            <article>
                                <span class="space-notification-dot" aria-hidden="true"></span>
                                <p><strong><?= $notification['type'] === 'ajout' ? 'Nouvelle annonce' : 'Annonce modifiée' ?></strong> · <?= $escape($notification['objet']) ?></p>
                                <time><?= date('d/m/Y', strtotime($notification['date_envoi'])) ?></time>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section id="avis" class="space-section" data-client-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">VOTRE HISTORIQUE</p>
                        <h2>Mes avis</h2>
                    </div>
                </div>
                <?php if ($reviews === []): ?>
                    <div class="space-empty">Vous n’avez pas encore déposé d’avis.</div>
                <?php else: ?>
                    <div class="space-review-list">
                        <?php foreach ($reviews as $review): ?>
                            <article><strong><?= $escape($review['objet']) ?></strong><span><?= str_repeat('★', (int) $review['note']) ?><?= str_repeat('☆', 5 - (int) $review['note']) ?></span><p><?= $escape($review['commentaire'] ?? '') ?></p></article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section id="messages" class="space-section space-messages-section" data-client-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">ÉCHANGE AVANT RÉSERVATION</p>
                        <h2>Messages</h2>
                    </div>
                </div>
                <?php require __DIR__ . '/../messages/panel.php'; ?>
            </section>

            <section id="profil" class="space-section space-profile-section" data-client-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">GAMING RENT · MON ESPACE</p>
                        <h2>Mon profil</h2>
                        <a class="space-text-link" href="<?= $baseUrl ?>/fiche-client?id=<?= (int) $user['id'] ?>">Voir ma fiche client</a>
                        <p class="space-profile-subtitle" id="profile-role">Chargement du compte…</p>
                    </div>
                </div>
                <dl class="space-profile-summary" id="profile-summary" hidden>
                    <div><dt>Nom</dt><dd data-profile-value="nom"></dd></div>
                    <div><dt>Prénom</dt><dd data-profile-value="prenom"></dd></div>
                    <div><dt>Surnom</dt><dd data-profile-value="surnom"></dd></div>
                    <div><dt>Adresse e-mail</dt><dd data-profile-value="email"></dd></div>
                    <div><dt>Téléphone</dt><dd data-profile-value="telephone"></dd></div>
                    <div><dt>Ville</dt><dd data-profile-value="ville"></dd></div>
                    <div><dt>Adresse</dt><dd data-profile-value="adresse"></dd></div>
                </dl>
                <button class="button primary space-profile-edit" id="profile-edit" type="button" hidden>Modifier mon profil</button>
                <form id="profile-form" class="space-profile-form" hidden>
                    <div class="space-profile-row">
                        <label class="space-profile-field" for="nom">Nom *
                            <input id="nom" name="nom" maxlength="80" autocomplete="family-name" required>
                        </label>
                        <label class="space-profile-field" for="prenom">Prénom *
                            <input id="prenom" name="prenom" maxlength="80" autocomplete="given-name" required>
                        </label>
                    </div>
                    <label class="space-profile-field" for="surnom">Surnom *
                        <input id="surnom" name="surnom" maxlength="50" autocomplete="nickname" required>
                    </label>
                    <label class="space-profile-field" for="email">Adresse e-mail (non modifiable)
                        <input id="email" type="email" readonly>
                    </label>
                    <div class="space-profile-row">
                        <label class="space-profile-field" for="telephone">Téléphone
                            <input id="telephone" name="telephone" type="tel" maxlength="20" autocomplete="tel">
                        </label>
                        <label class="space-profile-field" for="ville">Ville
                            <input id="ville" name="ville" maxlength="80" autocomplete="address-level2">
                        </label>
                    </div>
                    <label class="space-profile-field" for="adresse">Adresse
                        <input id="adresse" name="adresse" maxlength="255" autocomplete="street-address">
                    </label>
                    <div class="space-profile-actions">
                        <button class="button primary" type="submit">Enregistrer les modifications</button>
                        <button class="button secondary" id="profile-cancel" type="button">Annuler</button>
                    </div>
                </form>
                <div id="form-message" class="space-profile-message" role="status" aria-live="polite" hidden></div>
            </section>

            <section id="parametres" class="space-section space-account-settings" data-client-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">SÉCURITÉ DU COMPTE</p>
                        <h2>Paramètres</h2>
                    </div>
                </div>
                <label class="space-profile-field" for="account-email">Adresse e-mail du compte
                    <input id="account-email" type="email" value="<?= $escape($user['email']) ?>" readonly>
                </label>
                <form id="recovery-email-form" class="space-profile-form">
                    <label class="space-profile-field" for="recovery-email">Adresse e-mail de récupération
                        <input id="recovery-email" name="email" type="email" maxlength="150" autocomplete="email" required>
                    </label>
                    <p id="recovery-email-status" class="space-profile-message" role="status" aria-live="polite"></p>
                    <button class="button primary" type="submit">Envoyer le lien de vérification</button>
                    <p id="recovery-email-message" class="space-profile-message" role="status" aria-live="polite" hidden></p>
                </form>
                <div class="space-alert-setting" aria-label="Alertes d’annonces">
                    <span>Recevoir les alertes sur les annonces</span>
                    <label class="space-switch">
                        <input id="space-alert-toggle" type="checkbox" <?= $alertsEnabled ? 'checked' : '' ?>>
                        <span class="space-switch-track" aria-hidden="true"></span>
                        <span id="space-alert-state"><?= $alertsEnabled ? 'ON' : 'OFF' ?></span>
                    </label>
                </div>
                <p class="space-alert-message" id="space-alert-message" role="status" aria-live="polite" hidden></p>
                <details class="space-password-details">
                    <summary>Modifier mon mot de passe</summary>
                    <form id="change-password-form" method="post" action="/api/auth/change-password">
                        <label class="space-profile-field" for="old-password">Mot de passe actuel
                            <input id="old-password" name="ancien_mot_de_passe" type="password" autocomplete="current-password" required>
                        </label>
                        <label class="space-profile-field" for="new-password">Nouveau mot de passe
                            <input id="new-password" name="mot_de_passe" type="password" minlength="8" autocomplete="new-password" required>
                        </label>
                        <label class="space-profile-field" for="confirm-password">Confirmation
                            <input id="confirm-password" name="confirmation" type="password" minlength="8" autocomplete="new-password" required>
                        </label>
                        <button class="button primary" type="submit">Modifier le mot de passe</button>
                        <p id="password-message" class="space-profile-message" role="status" aria-live="polite" hidden></p>
                    </form>
                </details>
            </section>
        </div>
    <?php else: ?>
        <div class="space-content" id="tableau-de-bord">
            <section class="space-section" data-partner-dashboard-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">MON ESPACE PARTENAIRE</p>
                        <h1>Bonjour <?= $escape($user['surnom']) ?> !</h1>
                    </div>
                    <a class="button primary space-new-listing" href="<?= $baseUrl ?>/annonce/formulaire">+ Nouvelle annonce</a>
                </div>
                <div class="space-stats">
                    <a class="space-stat-link" href="<?= $baseUrl ?>/mes-reservations"><strong><?= number_format((float) $stats['montant_locations'], 0, ',', ' ') ?> MAD</strong><span>Prix total des locations</span></a>
                    <a class="space-stat-link" href="<?= $baseUrl ?>/mes-reservations"><strong><?= $stats['locations'] ?></strong><span>Nombre de locations</span></a>
                    <a class="space-stat-link" href="<?= $baseUrl ?>/mes-avis"><strong><?= $stats['note_moyenne'] !== null ? number_format((float) $stats['note_moyenne'], 1, ',', '') : '—' ?></strong><span>Note moyenne</span></a>
                </div>
            </section>

            <section class="space-section" data-partner-dashboard-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">SUIVI DE L’ACTIVITÉ</p>
                        <h2>Dashboard — Réservations</h2>
                    </div>
                </div>
                <div class="space-booking-stats">
                    <a class="space-booking-stat is-pending" href="<?= $baseUrl ?>/mes-reservations?statut=en_attente">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/><circle cx="12" cy="15" r="3"/><path d="M12 13v2l1.5 1"/></svg>
                        <strong><?= $stats['locations_en_attente'] ?></strong>
                        <span>Réservations en attente</span>
                    </a>
                    <a class="space-booking-stat is-confirmed" href="<?= $baseUrl ?>/mes-reservations?statut=confirmee">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/><path d="m9 15 2 2 4-4"/></svg>
                        <strong><?= $stats['locations_confirmees'] ?></strong>
                        <span>Confirmées</span>
                    </a>
                    <a class="space-booking-stat is-in-progress" href="<?= $baseUrl ?>/mes-reservations?statut=en_cours">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        <strong><?= $stats['locations_en_cours'] ?></strong>
                        <span>Locations en cours</span>
                    </a>
                    <a class="space-booking-stat is-completed" href="<?= $baseUrl ?>/mes-reservations?statut=terminee">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4.5 7.7 7.5 4.4 7.5-4.4M12 12v9m3-5 2 2 4-4"/></svg>
                        <strong><?= $stats['locations_terminees'] ?></strong>
                        <span>Locations terminées</span>
                    </a>
                    <a class="space-booking-stat is-refused" href="<?= $baseUrl ?>/mes-reservations?statut=refusee">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/></svg>
                        <strong><?= $stats['reservations_refusees'] ?></strong>
                        <span>Réservations refusées</span>
                    </a>
                    <a class="space-booking-stat is-premium" href="<?= $baseUrl ?>/mes-annonces">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 8 5 4 4-8 4 8 5-4-2 12H5L3 8Z"/><path d="M5 22h14"/></svg>
                        <strong><?= $stats['annonces_premium'] ?></strong>
                        <span>Annonces Premium</span>
                    </a>
                </div>
            </section>

            <section class="space-section" data-partner-dashboard-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">SUIVI DE VOS CLIENTS</p>
                        <h2>Locations récentes</h2>
                    </div>
                    <a class="space-text-link" href="<?= $baseUrl ?>/mes-reservations">Voir toutes les locations →</a>
                </div>
                <p id="reservation-message" class="space-reservation-message" role="status" aria-live="polite" hidden></p>
                <?php if ($locations === []): ?>
                    <div class="space-empty">Aucune location n’a encore été enregistrée.</div>
                <?php else: ?>
                    <div class="space-table-wrap">
                        <table class="space-rentals-table">
                            <thead>
                                <tr>
                                    <th>Client</th>
                                    <th>Matériel</th>
                                    <th>Dates</th>
                                    <th>Statut</th>
                                    <th>Total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($locations as $location): ?>
                                    <tr>
                                        <td><?= $escape($location['coordonnees_visibles'] ? $location['client_prenom'] . ' ' . $location['client_nom'] : $location['client_surnom']) ?></td>
                                        <td><?= $escape($location['objet']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($location['date_debut'])) ?> – <?= date('d/m/Y', strtotime($location['date_fin'])) ?></td>
                                        <td><span class="space-status status-<?= $escape($location['statut']) ?>"><?= $escape($reservationStatus[$location['statut']] ?? $location['statut']) ?></span></td>
                                        <td><?= number_format((float) $location['prix_total'], 0, ',', ' ') ?> MAD</td>
                                        <td>
                                            <button class="space-consult-button" type="button" data-space-dialog-open="location-details-<?= (int) $location['id'] ?>" aria-haspopup="dialog">Consulter</button>
                                            <dialog class="space-detail-dialog" id="location-details-<?= (int) $location['id'] ?>" aria-labelledby="location-title-<?= (int) $location['id'] ?>">
                                                <div class="space-detail-heading">
                                                    <h2 id="location-title-<?= (int) $location['id'] ?>">Détail de la location</h2>
                                                    <form method="dialog"><button class="space-dialog-close" aria-label="Fermer">×</button></form>
                                                </div>
                                                <div class="space-detail-product">
                                                    <?php if (!empty($location['photo'])): ?>
                                                        <img src="<?= $escape($location['photo']) ?>" alt="<?= $escape($location['objet']) ?>">
                                                    <?php else: ?>
                                                        <div class="space-image-empty" aria-hidden="true">🎮</div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <strong><?= $escape($location['objet']) ?></strong>
                                                        <span>Du <?= date('d/m/Y', strtotime($location['date_debut'])) ?> au <?= date('d/m/Y', strtotime($location['date_fin'])) ?></span>
                                                        <span>Total : <?= number_format((float) $location['prix_total'], 2, ',', ' ') ?> MAD</span>
                                                        <?php if ($location['livraison']): ?>
                                                            <span>Frais de livraison : <?= number_format((float) $location['frais_livraison'], 2, ',', ' ') ?> MAD (une seule fois)</span>
                                                        <?php endif; ?>
                                                        <span>Statut : <?= $escape($reservationStatus[$location['statut']] ?? $location['statut']) ?></span>
                                                    </div>
                                                </div>
                                                <div class="space-detail-client">
                                                    <h3>Informations du client</h3>
                                                    <?php if ($location['coordonnees_visibles']): ?>
                                                        <p><strong>Nom :</strong> <?= $escape($location['client_prenom'] . ' ' . $location['client_nom']) ?> (<?= $escape($location['client_surnom']) ?>)</p>
                                                        <p><strong>E-mail :</strong> <?= $escape($location['client_email']) ?></p>
                                                        <p><strong>Téléphone :</strong> <?= $escape($location['client_telephone'] ?: 'Non renseigné') ?></p>
                                                    <?php else: ?>
                                                        <p><strong>Pseudo :</strong> <?= $escape($location['client_surnom']) ?></p>
                                                        <p>Les coordonnées sont disponibles uniquement pour une réservation confirmée.</p>
                                                    <?php endif; ?>
                                                    <p><a class="space-text-link" href="<?= $baseUrl ?>/fiche-client?id=<?= (int) $location['client_id'] ?>">Voir la fiche client</a></p>
                                                    <p><strong>Mode de remise :</strong> <?= $location['livraison'] ? 'Livraison' : 'Retrait sur place' ?></p>
                                                    <p><strong>État de remise :</strong> <?= $escape($deliveryStatus[$location['etat_remise'] ?? 'a_preparer'] ?? 'À préparer') ?></p>
                                                    <?php if ($location['livraison'] && $location['adresse_livraison']): ?>
                                                        <p><strong>Adresse de livraison :</strong> <?= $escape($location['adresse_livraison']) ?></p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="space-detail-actions">
                                                    <a class="p3-action" href="<?= $baseUrl ?>/espace?reservation_id=<?= (int) $location['id'] ?>#messages">Contacter</a>
                                                    <?php if ($location['statut'] === 'terminee' || ($location['statut'] === 'en_cours' && $location['date_fin'] < date('Y-m-d'))): ?><a class="p3-action" href="<?= $baseUrl ?>/evaluer?reservation=<?= (int) $location['id'] ?>">Évaluer</a><?php endif; ?>
                                                    <?php if ($location['statut'] === 'en_attente'): ?>
                                                        <button class="p3-action" type="button" data-reservation-id="<?= (int) $location['id'] ?>" data-reservation-action="confirmee">Confirmer</button>
                                                        <button class="p3-action" type="button" data-reservation-id="<?= (int) $location['id'] ?>" data-reservation-action="refusee">Refuser</button>
                                                    <?php endif; ?>
                                                    <?php if ($location['statut'] === 'confirmee'
                                                        && $location['date_debut'] <= date('Y-m-d')
                                                        && $location['etat_remise'] === 'effectuee'): ?>
                                                        <button class="p3-action" type="button" data-reservation-id="<?= (int) $location['id'] ?>" data-reservation-action="en_cours">Démarrer la location</button>
                                                    <?php endif; ?>
                                                    <?php if ($location['statut'] === 'en_cours'): ?>
                                                        <button class="p3-action" type="button" data-reservation-id="<?= (int) $location['id'] ?>" data-reservation-action="terminee">Terminer la location</button>
                                                    <?php endif; ?>
                                                    <?php if (in_array($location['statut'], ['en_attente', 'confirmee'], true)
                                                        && $location['etat_remise'] !== 'effectuee'
                                                        && !($location['livraison'] && $location['etat_remise'] === 'en_cours')): ?>
                                                        <button class="p3-action" type="button" data-reservation-id="<?= (int) $location['id'] ?>" data-reservation-action="annulee">Annuler</button>
                                                    <?php endif; ?>
                                                </div>
                                            </dialog>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <section id="messages" class="space-section space-messages-section" data-partner-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">ÉCHANGE AVANT RÉSERVATION</p>
                        <h2>Messages</h2>
                    </div>
                </div>
                <?php require __DIR__ . '/../messages/panel.php'; ?>
            </section>

            <section id="profil" class="space-section space-profile-section" data-partner-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">GAMING RENT · MON ESPACE</p>
                        <h2>Mon profil</h2>
                        <p class="space-profile-subtitle" id="profile-role">Chargement du compte…</p>
                    </div>
                </div>
                <dl class="space-profile-summary" id="profile-summary" hidden>
                    <div><dt>Nom</dt><dd data-profile-value="nom"></dd></div>
                    <div><dt>Prénom</dt><dd data-profile-value="prenom"></dd></div>
                    <div><dt>Surnom</dt><dd data-profile-value="surnom"></dd></div>
                    <div><dt>Adresse e-mail</dt><dd data-profile-value="email"></dd></div>
                    <div><dt>Téléphone</dt><dd data-profile-value="telephone"></dd></div>
                    <div><dt>Ville</dt><dd data-profile-value="ville"></dd></div>
                    <div><dt>Adresse</dt><dd data-profile-value="adresse"></dd></div>
                </dl>
                <button class="button primary space-profile-edit" id="profile-edit" type="button" hidden>Modifier mon profil</button>
                <form id="profile-form" class="space-profile-form" hidden>
                    <div class="space-profile-row">
                        <label class="space-profile-field" for="nom">Nom *
                            <input id="nom" name="nom" maxlength="80" autocomplete="family-name" required>
                        </label>
                        <label class="space-profile-field" for="prenom">Prénom *
                            <input id="prenom" name="prenom" maxlength="80" autocomplete="given-name" required>
                        </label>
                    </div>
                    <label class="space-profile-field" for="surnom">Surnom *
                        <input id="surnom" name="surnom" maxlength="50" autocomplete="nickname" required>
                    </label>
                    <label class="space-profile-field" for="email">Adresse e-mail (non modifiable)
                        <input id="email" type="email" readonly>
                    </label>
                    <div class="space-profile-row">
                        <label class="space-profile-field" for="telephone">Téléphone
                            <input id="telephone" name="telephone" type="tel" maxlength="20" autocomplete="tel">
                        </label>
                        <label class="space-profile-field" for="ville">Ville
                            <input id="ville" name="ville" maxlength="80" autocomplete="address-level2">
                        </label>
                    </div>
                    <label class="space-profile-field" for="adresse">Adresse
                        <input id="adresse" name="adresse" maxlength="255" autocomplete="street-address">
                    </label>
                    <div class="space-profile-actions">
                        <button class="button primary" type="submit">Enregistrer les modifications</button>
                        <button class="button secondary" id="profile-cancel" type="button">Annuler</button>
                    </div>
                </form>
                <div id="form-message" class="space-profile-message" role="status" aria-live="polite" hidden></div>
            </section>

            <section id="parametres" class="space-section space-account-settings" data-partner-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">SÉCURITÉ DU COMPTE</p>
                        <h2>Paramètres</h2>
                    </div>
                </div>
                <label class="space-profile-field" for="account-email">Adresse e-mail du compte
                    <input id="account-email" type="email" value="<?= $escape($user['email']) ?>" readonly>
                </label>
                <form id="recovery-email-form" class="space-profile-form">
                    <label class="space-profile-field" for="recovery-email">Adresse e-mail de récupération
                        <input id="recovery-email" name="email" type="email" maxlength="150" autocomplete="email" required>
                    </label>
                    <p id="recovery-email-status" class="space-profile-message" role="status" aria-live="polite"></p>
                    <button class="button primary" type="submit">Envoyer le lien de vérification</button>
                    <p id="recovery-email-message" class="space-profile-message" role="status" aria-live="polite" hidden></p>
                </form>
                <details class="space-password-details">
                    <summary>Modifier mon mot de passe</summary>
                    <form id="change-password-form" method="post" action="/api/auth/change-password">
                        <label class="space-profile-field" for="old-password">Mot de passe actuel
                            <input id="old-password" name="ancien_mot_de_passe" type="password" autocomplete="current-password" required>
                        </label>
                        <label class="space-profile-field" for="new-password">Nouveau mot de passe
                            <input id="new-password" name="mot_de_passe" type="password" minlength="8" autocomplete="new-password" required>
                        </label>
                        <label class="space-profile-field" for="confirm-password">Confirmation
                            <input id="confirm-password" name="confirmation" type="password" minlength="8" autocomplete="new-password" required>
                        </label>
                        <button class="button primary" type="submit">Modifier le mot de passe</button>
                        <p id="password-message" class="space-profile-message" role="status" aria-live="polite" hidden></p>
                    </form>
                </details>
            </section>

        </div>
    <?php endif; ?>
</main>
<footer class="space-footer">
    <span><strong>GameRent</strong> – Votre plateforme de location gaming</span>
    <span>Accueil · Catégories · À propos · Contact</span>
    <span>contact@gamerent.ma · Maroc</span>
</footer>
</body>
</html>
