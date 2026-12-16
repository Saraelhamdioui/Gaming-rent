<section id="reclamations" class="space-section space-reclamation-section" <?= $isClient ? 'data-client-section' : 'data-partner-section' ?>>
    <div class="space-heading">
        <div>
            <p class="space-eyebrow">ASSISTANCE</p>
            <h2>Nouvelle réclamation</h2>
        </div>
    </div>
    <?php if ($complaintError !== null): ?>
        <p class="space-complaint-error" role="alert"><?= $escape($complaintError) ?></p>
    <?php endif; ?>
    <form class="space-complaint-form" action="<?= $escape($baseUrl) ?>/espace#reclamations" method="post">
        <input type="hidden" name="form_type" value="reclamation">
        <input type="hidden" name="csrf" value="<?= $escape(Csrf::token()) ?>">
        <label for="reclamation-reservation">Réservation associée</label>
        <select id="reclamation-reservation" name="reservation_id">
            <option value="" <?= $complaintReservationId === '' ? 'selected' : '' ?>>Sans réservation</option>
            <?php foreach ($reclamationReservations as $row): ?>
                <option value="<?= (int) $row['id'] ?>" <?= $complaintReservationId === (string) $row['id'] ? 'selected' : '' ?>>
                    #<?= (int) $row['id'] ?> · <?= $escape($row['objet']) ?> · <?= $escape($row['date_debut']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label for="reclamation-subject">Sujet</label>
        <input id="reclamation-subject" name="sujet" required minlength="3" maxlength="120"
               placeholder="Sujet" value="<?= $escape($complaintSubject) ?>">
        <label for="reclamation-message">Votre message</label>
        <textarea id="reclamation-message" name="message" required minlength="10" maxlength="2000"
                  rows="4" placeholder="Votre message"><?= $escape($complaintMessage) ?></textarea>
        <button class="button primary" type="submit">Envoyer</button>
    </form>

    <div class="space-heading space-complaint-history-heading">
        <h2>Mes réclamations</h2>
    </div>
    <?php if ($userComplaints === []): ?>
        <div class="space-empty">Vous n’avez pas encore envoyé de réclamation.</div>
    <?php else: ?>
        <div class="space-complaint-history" data-space-pagination-items="article" data-space-pagination-label="réclamations">
            <?php foreach ($userComplaints as $row): ?>
                <article>
                    <strong><?= $escape($row['sujet']) ?></strong>
                    <span> · <?= $escape(Reclamation::STATUSES[$row['statut']] ?? $row['statut']) ?></span>
                    <p><?= $escape($row['message']) ?></p>
                    <?php if ($row['reponse']): ?>
                        <p><strong>Réponse :</strong> <?= $escape($row['reponse']) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
