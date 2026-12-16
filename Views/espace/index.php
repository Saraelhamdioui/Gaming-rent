<?php
declare(strict_types=1);

$user = Auth::requireRole(['client', 'partenaire']);
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '/') {
    $baseUrl = '';
}

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$db = Database::connection();
$reservationModel = new Reservation($db);
$reservationModel->expirePending();
$espace = new Espace($db);
$notificationModel = new Notification($db);
Notification::safeSyncEvaluationReminders($db);
$notifications = $notificationModel->history((int) $user['id'], 8);
$unreadNotificationCount = $notificationModel->unreadCount((int) $user['id']);
$reclamationModel = new Reclamation($db);
$isClient = $user['role'] === 'client';
$avatarInitials = strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1));
$complaintError = is_string($_SESSION['reclamation_error'] ?? null)
    ? $_SESSION['reclamation_error']
    : null;
$complaintDraft = is_array($_SESSION['reclamation_draft'] ?? null)
    ? $_SESSION['reclamation_draft']
    : [];
unset($_SESSION['reclamation_error'], $_SESSION['reclamation_draft']);
$complaintSubject = is_string($complaintDraft['sujet'] ?? null) ? $complaintDraft['sujet'] : '';
$complaintMessage = is_string($complaintDraft['message'] ?? null) ? $complaintDraft['message'] : '';
$complaintReservationId = is_string($complaintDraft['reservation_id'] ?? null)
    ? $complaintDraft['reservation_id']
    : '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && ($_POST['form_type'] ?? '') === 'reclamation') {
    Csrf::verify();
    $complaintSubject = is_string($_POST['sujet'] ?? null) ? $_POST['sujet'] : '';
    $complaintMessage = is_string($_POST['message'] ?? null) ? $_POST['message'] : '';
    $complaintReservationId = is_string($_POST['reservation_id'] ?? null)
        ? $_POST['reservation_id']
        : '';
    try {
        $reclamationModel->create(
            (int) $user['id'],
            $complaintReservationId !== '' ? (int) $complaintReservationId : null,
            $complaintSubject,
            $complaintMessage
        );
        header('Location: ' . $baseUrl . '/espace#reclamations', true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        $_SESSION['reclamation_error'] = $exception->getMessage();
        $_SESSION['reclamation_draft'] = [
            'sujet' => $complaintSubject,
            'message' => $complaintMessage,
            'reservation_id' => $complaintReservationId,
        ];
        header('Location: ' . $baseUrl . '/espace#reclamations', true, 303);
        exit;
    }
}

$reclamationReservations = $reclamationModel->reservationsFor((int) $user['id']);
$userComplaints = $reclamationModel->forAuthor((int) $user['id']);

if ($isClient) {
    $reservations = $espace->clientReservations((int) $user['id']);
    $reviews = $espace->clientReviews((int) $user['id']);
    $alertsEnabled = $espace->clientAlertsEnabled((int) $user['id']);
} else {
    $stats = $espace->partnerStats((int) $user['id']);
    $locations = $espace->partnerRecentReservations((int) $user['id']);
}
$pendingEvaluations = $espace->pendingEvaluations((int) $user['id'], $isClient ? 'client' : 'partenaire');
$pendingEvaluationCount = count($pendingEvaluations);
$notificationCount = $unreadNotificationCount;
$notificationHref = '#notifications';

$reservationStatus = [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'en_cours' => 'En cours',
    'terminee' => 'Terminée',
    'refusee' => 'Refusée',
    'annulee' => 'Annulée',
    'expiree' => 'Délai de réservation terminé',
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
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/glass.css">
    <script defer src="<?= $baseUrl ?>/assets/js/glass.js"></script>
    <script src="<?= $baseUrl ?>/assets/js/espace.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/profil.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/messages.js" defer></script>
    <script src="<?= $baseUrl ?>/assets/js/password.js" defer></script>
    <?php if (!$isClient): ?>
        <script src="<?= $baseUrl ?>/assets/js/reservations.js" defer></script>
    <?php endif; ?>
</head>
<body class="space-body space-account-body<?= $isClient ? ' space-client-body' : ' space-partner-body' ?>">
<header class="space-header">
    <nav class="space-topbar" aria-label="Navigation principale">
        <button class="space-sidebar-toggle" id="space-sidebar-toggle" type="button" aria-controls="space-sidebar" aria-expanded="true" aria-label="Masquer le menu latéral">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
        </button>
        <a class="space-brand" href="<?= $baseUrl ?>/">Game<span>Rent</span></a>
        <a href="<?= $baseUrl ?>/">Accueil</a>
        <?php if ($isClient): ?>
            <a href="<?= $baseUrl ?>/#univers">Catégories</a>
        <?php else: ?>
            <a href="<?= $baseUrl ?>/espace">Mon espace</a>
        <?php endif; ?>
        <?php require __DIR__ . '/../partials/space-search.php'; ?>
        <a class="space-bell" href="<?= $escape($notificationHref) ?>" aria-label="<?= $notificationCount > 0 ? $notificationCount . ' notifications' : 'Notifications' ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"/></svg>
            <?php if ($notificationCount > 0): ?><span class="space-bell-count"><?= $notificationCount > 99 ? '99+' : $notificationCount ?></span><?php endif; ?>
        </a>
        <?php if ($isClient): ?>
            <a class="space-top-account" href="#profil">Mon profil</a>
        <?php else: ?>
            <a class="space-top-account space-top-account-initials" href="#profil" aria-label="Mon profil, <?= $escape($user['surnom']) ?>" title="<?= $escape($user['surnom']) ?>"><?= $escape($avatarInitials) ?></a>
        <?php endif; ?>
    </nav>
</header>

<main class="space-layout">
    <aside class="space-sidebar" id="space-sidebar">
        <div class="space-avatar" aria-hidden="true"><?= $escape($avatarInitials) ?></div>
        <strong><?= $escape($user['surnom']) ?></strong>
        <span class="space-role"><?= $isClient ? 'Client' : 'Partenaire' ?></span>
        <nav aria-label="Navigation de mon espace">
            <?php if ($isClient): ?>
                <a href="#profil" data-client-tab="profil"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg></span><span class="space-nav-label">Mon profil</span></a>
                <a href="<?= $baseUrl ?>/mes-reservations" data-client-tab="reservations"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><span class="space-nav-label">Mes réservations</span><?php if ($pendingEvaluationCount > 0): ?><span class="space-side-count"><?= $pendingEvaluationCount ?></span><?php endif; ?></a>
                <a href="#messages"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/></svg></span><span class="space-nav-label">Messages</span></a>
                <a href="#notifications"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"/></svg></span><span class="space-nav-label">Mes notifications</span><?php if ($unreadNotificationCount > 0): ?><span class="space-side-count"><?= $unreadNotificationCount ?></span><?php endif; ?></a>
                <a href="#avis"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3l-5.6 2.9 1.1-6.2L3 9.6l6.2-.9L12 3Z"/></svg></span><span class="space-nav-label">Mes avis</span></a>
                <a href="#reclamations"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V6l8-3Z"/><path d="M12 8v4m0 4h.01"/></svg></span><span class="space-nav-label">Réclamations</span></a>
                <a href="#parametres" data-client-tab="parametres"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.7Z"/></svg></span><span class="space-nav-label">Paramètres</span></a>
            <?php else: ?>
                <a class="is-current" href="<?= $baseUrl ?>/espace"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7h-6v7H4a1 1 0 0 1-1-1V10Z"/></svg></span><span class="space-nav-label">Mon tableau de bord</span></a>
                <a href="<?= $baseUrl ?>/mes-annonces"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h6m-6 4h10"/></svg></span><span class="space-nav-label">Mes annonces</span></a>
                <a href="<?= $baseUrl ?>/mes-reservations"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18m5 5 2 2 4-4"/></svg></span><span class="space-nav-label">Mes locations</span><?php if ($stats['locations_en_attente'] > 0): ?><span class="space-side-count"><?= $stats['locations_en_attente'] ?></span><?php endif; ?></a>
                <a href="#notifications"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"/></svg></span><span class="space-nav-label">Mes notifications</span><?php if ($unreadNotificationCount > 0): ?><span class="space-side-count"><?= $unreadNotificationCount ?></span><?php endif; ?></a>
                <a href="#messages"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/></svg></span><span class="space-nav-label">Messages</span></a>
                <a href="<?= $baseUrl ?>/mes-avis"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3l-5.6 2.9 1.1-6.2L3 9.6l6.2-.9L12 3Z"/></svg></span><span class="space-nav-label">Mes avis</span></a>
                <a href="#reclamations"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V6l8-3Z"/><path d="M12 8v4m0 4h.01"/></svg></span><span class="space-nav-label">Réclamations</span></a>
                <a href="#profil"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg></span><span class="space-nav-label">Mon profil</span></a>
                <a href="#parametres"><span class="space-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.7Z"/></svg></span><span class="space-nav-label">Paramètres</span></a>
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
                <?php if ($pendingEvaluations !== []): ?>
                    <div class="space-evaluation-alert" role="status">
                        <div>
                            <strong>Évaluation à faire</strong>
                            <p>Votre avis reste privé jusqu’à ce que le partenaire ait évalué la location, ou jusqu’à sa publication automatique après une semaine.</p>
                        </div>
                        <div class="space-evaluation-pending-list">
                            <?php foreach ($pendingEvaluations as $pendingEvaluation): ?>
                                <article>
                                    <span><strong><?= $escape($pendingEvaluation['objet']) ?></strong> · <?= $escape($pendingEvaluation['interlocuteur']) ?> · <?= date('d/m/Y', strtotime($pendingEvaluation['date_fin'])) ?></span>
                                    <a class="space-evaluation-action" href="<?= $baseUrl ?>/evaluer?reservation=<?= (int) $pendingEvaluation['reservation_id'] ?>">Évaluer</a>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($reservations === []): ?>
                    <div class="space-empty">Vous n’avez pas encore de réservation. Découvrez les annonces disponibles.</div>
                <?php else: ?>
                    <div class="space-reservation-list" data-space-pagination-items="article" data-space-pagination-label="réservations">
                        <?php foreach ($reservations as $reservation): ?>
                            <article class="space-reservation">
                                <?php if (!empty($reservation['photo'])): ?>
                                    <img src="<?= $escape($reservation['photo']) ?>" alt="<?= $escape($reservation['objet']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="space-image-empty" aria-hidden="true">🎮</div>
                                <?php endif; ?>
                                <div class="space-reservation-details">
                                    <strong><?= $escape($reservation['objet']) ?></strong>
                                    <span><?= number_format((float) $reservation['prix_jour'], 2, ',', ' ') ?> MAD / jour</span>
                                    <?php if ((float) $reservation['remise_pourcentage'] > 0): ?>
                                        <span>Remise Premium appliquée : -<?= (int) $reservation['remise_pourcentage'] ?> %</span>
                                    <?php endif; ?>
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
                        <p class="space-eyebrow">ACTUALITÉS DE VOTRE COMPTE</p>
                        <h2>Mes notifications</h2>
                        <a class="space-text-link" href="<?= $baseUrl ?>/notifications">Voir l’historique complet</a>
                    </div>
                </div>
                <?php if ($notifications === []): ?>
                    <div class="space-empty">Vous n’avez pas de nouvelle notification.</div>
                <?php else: ?>
                    <div class="space-notification-list" data-space-pagination-items="article" data-space-pagination-label="notifications">
                        <?php foreach ($notifications as $notification): ?>
                            <?php $presentation = $notificationModel->presentation($notification, $baseUrl, $user['role']); ?>
                            <article>
                                <?php if (!$notification['lue']): ?><span class="space-notification-dot" aria-hidden="true"></span><?php endif; ?>
                                <p>
                                    <?php if ($presentation['evaluation_done']): ?>
                                        <span class="notification-evaluation-done"><?= $escape($presentation['text']) ?></span>
                                    <?php else: ?>
                                        <a href="<?= $escape($presentation['href']) ?>"><?= $escape($presentation['text']) ?></a>
                                    <?php endif; ?>
                                </p>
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
                        <p class="space-profile-subtitle">
                            Chaque avis indique ce que vous avez noté. Les étoiles correspondent à votre note sur 5 ;
                            le commentaire est facultatif.
                        </p>
                    </div>
                </div>
                <?php if ($reviews === []): ?>
                    <div class="space-empty">Vous n’avez pas encore déposé d’avis.</div>
                <?php else: ?>
                    <div class="space-review-list" data-space-pagination-items="article" data-space-pagination-label="avis">
                        <?php foreach ($reviews as $review): ?>
                            <?php
                            $reviewTarget = $review['cible'] === 'objet' ? 'le matériel' : 'le partenaire';
                            $reviewNote = (int) $review['note'];
                            ?>
                            <article>
                                <strong><?= $escape($review['objet']) ?> · Votre avis sur <?= $reviewTarget ?></strong>
                                <span aria-label="Votre note sur <?= $reviewTarget ?> : <?= $reviewNote ?> sur 5">
                                    Note : <?= $reviewNote ?>/5 ·
                                    <?= str_repeat('★', $reviewNote) ?><?= str_repeat('☆', 5 - $reviewNote) ?>
                                </span>
                                <p><strong>Votre commentaire sur <?= $reviewTarget ?> :</strong>
                                    <?= $review['commentaire'] !== null && $review['commentaire'] !== ''
                                        ? $escape($review['commentaire'])
                                        : 'Aucun commentaire ajouté.' ?>
                                </p>
                                <time>Déposé le <?= date('d/m/Y', strtotime($review['date_soumission'])) ?></time>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <?php require __DIR__ . '/../reclamations/section.php'; ?>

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
                <div class="space-partner-welcome">
                    <div class="space-partner-welcome-copy">
                        <p class="space-eyebrow">MON ESPACE PARTENAIRE</p>
                        <h1>Bonjour, <?= $escape($user['surnom']) ?></h1>
                        <p>Voici un aperçu de votre activité sur GameRent.</p>
                        <div class="space-partner-welcome-actions">
                            <a class="space-welcome-manage" href="<?= $baseUrl ?>/mes-annonces">Gérer mes annonces <span aria-hidden="true">→</span></a>
                            <a class="button primary space-new-listing" href="<?= $baseUrl ?>/annonce/formulaire">+ Nouvelle annonce</a>
                        </div>
                    </div>
                </div>
                <div class="space-stats">
                    <a class="space-stat-link" href="<?= $baseUrl ?>/mes-reservations">
                        <span class="space-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18m-5 5h2"/></svg></span>
                        <span class="space-stat-label">Prix total des locations</span>
                        <strong><?= number_format((float) $stats['montant_locations'], 0, ',', ' ') ?> MAD</strong>
                        <svg class="space-stat-sparkline" viewBox="0 0 160 60" aria-hidden="true"><path d="M2 49c14 0 12-10 23-10s10 13 22 8 11-27 23-24 12 22 23 14 12-32 24-23 12 27 23 18 11-24 18-21 7 11 25-8"/></svg>
                    </a>
                    <a class="space-stat-link" href="<?= $baseUrl ?>/mes-reservations">
                        <span class="space-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span>
                        <span class="space-stat-label">Nombre de locations</span>
                        <strong><?= $stats['locations'] ?></strong>
                        <svg class="space-stat-sparkline" viewBox="0 0 160 60" aria-hidden="true"><path d="M2 49c14 0 12-10 23-10s10 13 22 8 11-27 23-24 12 22 23 14 12-32 24-23 12 27 23 18 11-24 18-21 7 11 25-8"/></svg>
                    </a>
                    <a class="space-stat-link" href="<?= $baseUrl ?>/mes-avis">
                        <span class="space-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3l-5.6 2.9 1.1-6.2L3 9.6l6.2-.9L12 3Z"/></svg></span>
                        <span class="space-stat-label">Note moyenne</span>
                        <strong><?= $stats['note_moyenne'] !== null ? number_format((float) $stats['note_moyenne'], 1, ',', '') : '—' ?></strong>
                        <svg class="space-stat-sparkline" viewBox="0 0 160 60" aria-hidden="true"><path d="M2 49c14 0 12-10 23-10s10 13 22 8 11-27 23-24 12 22 23 14 12-32 24-23 12 27 23 18 11-24 18-21 7 11 25-8"/></svg>
                    </a>
                </div>
            </section>

            <section class="space-section" data-partner-dashboard-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">SUIVI DE L’ACTIVITÉ</p>
                        <h2>Aperçu de votre activité</h2>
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
                        <h2>Vos dernières locations</h2>
                    </div>
                    <a class="space-text-link" href="<?= $baseUrl ?>/mes-reservations">Voir toutes les locations →</a>
                </div>
                <p id="reservation-message" class="space-reservation-message" role="status" aria-live="polite" hidden></p>
                <?php if ($locations === []): ?>
                    <div class="space-empty">Aucune location n’a encore été enregistrée.</div>
                <?php else: ?>
                    <div class="space-recent-rentals" data-space-pagination-items=".space-recent-rental" data-space-pagination-label="locations">
                        <?php foreach ($locations as $location): ?>
                            <article class="space-recent-rental">
                                <div class="space-rental-product">
                                    <?php if (!empty($location['photo'])): ?>
                                        <img src="<?= $escape($location['photo']) ?>" alt="" loading="lazy">
                                    <?php else: ?>
                                        <span class="space-rental-placeholder" aria-hidden="true">🎮</span>
                                    <?php endif; ?>
                                    <strong><?= $escape($location['objet']) ?></strong>
                                </div>
                                <span class="space-rental-period">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
                                    <?= date('d/m/Y', strtotime($location['date_debut'])) ?> – <?= date('d/m/Y', strtotime($location['date_fin'])) ?>
                                </span>
                                <span class="space-rental-client">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                                    <?= $escape($location['coordonnees_visibles'] ? $location['client_prenom'] . ' ' . $location['client_nom'] : $location['client_surnom']) ?>
                                </span>
                                <span class="space-status space-rental-status status-<?= $escape($location['statut']) ?>"><?= $escape($reservationStatus[$location['statut']] ?? $location['statut']) ?></span>
                                <strong class="space-rental-total"><?= number_format((float) $location['prix_total'], 0, ',', ' ') ?> MAD</strong>
                                <div class="space-rental-actions">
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
                                            <?php if (empty($location['partenaire_a_evalue']) && ($location['statut'] === 'terminee' || ($location['statut'] === 'en_cours' && $location['date_fin'] < date('Y-m-d')))): ?><a class="p3-action" href="<?= $baseUrl ?>/evaluer?reservation=<?= (int) $location['id'] ?>">Évaluer</a><?php endif; ?>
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
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section id="notifications" class="space-section" data-partner-section>
                <div class="space-heading">
                    <div>
                        <p class="space-eyebrow">SUIVI DE VOS LOCATIONS</p>
                        <h2>Mes notifications</h2>
                        <a class="space-text-link" href="<?= $baseUrl ?>/notifications">Voir l’historique complet</a>
                    </div>
                </div>
                <?php if ($notifications !== []): ?>
                    <div class="space-notification-list" data-space-pagination-items="article" data-space-pagination-label="notifications">
                        <?php foreach ($notifications as $notification): ?>
                            <?php $presentation = $notificationModel->presentation($notification, $baseUrl, $user['role']); ?>
                            <article>
                                <?php if (!$notification['lue']): ?><span class="space-notification-dot" aria-hidden="true"></span><?php endif; ?>
                                <p>
                                    <?php if ($presentation['evaluation_done']): ?>
                                        <span class="notification-evaluation-done"><?= $escape($presentation['text']) ?></span>
                                    <?php else: ?>
                                        <a href="<?= $escape($presentation['href']) ?>"><?= $escape($presentation['text']) ?></a>
                                    <?php endif; ?>
                                </p>
                                <time><?= date('d/m/Y', strtotime($notification['date_envoi'])) ?></time>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($pendingEvaluations !== []): ?>
                    <div class="space-evaluation-alert" role="status">
                        <div>
                            <strong>Évaluation à faire</strong>
                            <p>Évaluez le client. Le rappel restera affiché jusqu’à l’envoi de votre avis.</p>
                        </div>
                        <div class="space-evaluation-pending-list">
                            <?php foreach ($pendingEvaluations as $pendingEvaluation): ?>
                                <article>
                                    <span><strong><?= $escape($pendingEvaluation['objet']) ?></strong> · <?= $escape($pendingEvaluation['interlocuteur']) ?> · <?= date('d/m/Y', strtotime($pendingEvaluation['date_fin'])) ?></span>
                                    <a class="space-evaluation-action" href="<?= $baseUrl ?>/evaluer?reservation=<?= (int) $pendingEvaluation['reservation_id'] ?>">Évaluer</a>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="space-empty">Vous n’avez aucune évaluation en attente.</div>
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

            <?php require __DIR__ . '/../reclamations/section.php'; ?>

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
