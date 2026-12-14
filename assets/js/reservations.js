(function () {
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
const message = document.getElementById('reservation-message');
const appBase = document.querySelector('meta[name="app-base"]')?.content ?? '';
const statusFilter = document.getElementById('reservation-status-filter');
const reservationSearch = document.getElementById('reservation-search');
const filterCount = document.getElementById('reservation-filter-count');
const calendarRoot = document.getElementById('partner-availability-calendar');

statusFilter?.addEventListener('change', filterPartnerReservations);
reservationSearch?.addEventListener('input', filterPartnerReservations);

function showMessage(text) {
    if (message) {
        message.textContent = text;
        message.hidden = false;
    }
}

async function sendRequest(url, method, data = null) {
    const options = {
        method,
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json' }
    };
    if (method !== 'GET') {
        options.headers['X-CSRF-Token'] = csrfToken;
    }
    if (data !== null) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(data);
    }
    const response = await fetch(`${appBase}${url}`, options);
    const result = await response.json();
    if (!response.ok || !result.success) {
        throw new Error(result.message || 'Une erreur est survenue.');
    }
    return result.data;
}

const reservationForm = document.getElementById('reservation-form');
if (reservationForm) {
    const deliveryOptions = [...reservationForm.querySelectorAll('[name="livraison"]')];
    const address = document.getElementById('delivery-address');
    const priceEstimate = document.getElementById('reservation-price-estimate');
    const startDate = reservationForm.elements.namedItem('date_debut');
    const endDate = reservationForm.elements.namedItem('date_fin');
    const dailyPrice = Number(reservationForm.dataset.dailyPrice);
    const deliveryFee = Number(reservationForm.dataset.deliveryFee);

    const updatePriceEstimate = () => {
        const start = new Date(`${startDate.value}T00:00:00`);
        const end = new Date(`${endDate.value}T00:00:00`);
        const validDates = startDate.value && endDate.value && end >= start;
        if (!validDates) {
            priceEstimate.textContent = 'Total estimé : sélectionnez vos dates.';
            return;
        }
        const days = Math.round((end - start) / 86400000) + 1;
        const wantsDelivery = deliveryOptions.some((option) => option.checked && option.value === '1');
        const fee = wantsDelivery ? deliveryFee : 0;
        const total = days * dailyPrice + fee;
        priceEstimate.textContent = `Location : ${(days * dailyPrice).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} MAD · Livraison : ${fee.toLocaleString('fr-FR', { minimumFractionDigits: 2 })} MAD · Total : ${total.toLocaleString('fr-FR', { minimumFractionDigits: 2 })} MAD`;
    };

    endDate.min = startDate.min;
    startDate.addEventListener('change', () => {
        endDate.min = startDate.value || startDate.min;
        if (endDate.value && endDate.value < endDate.min) {
            endDate.value = '';
        }
        updatePriceEstimate();
    });
    const syncDeliveryFields = () => {
        const wantsDelivery = deliveryOptions.some((option) => option.checked && option.value === '1');
        address.hidden = !wantsDelivery;
        address.querySelector('input').required = wantsDelivery;
        updatePriceEstimate();
    };
    endDate.addEventListener('change', updatePriceEstimate);
    deliveryOptions.forEach((option) => option.addEventListener('change', syncDeliveryFields));
    syncDeliveryFields();

    reservationForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = new FormData(reservationForm);
        const data = {
            annonce_id: Number(reservationForm.dataset.annonce),
            date_debut: form.get('date_debut'),
            date_fin: form.get('date_fin'),
            livraison: form.get('livraison') === '1',
            adresse_livraison: form.get('adresse_livraison') || ''
        };
        try {
            await sendRequest('/api/reservations', 'POST', data);
            showMessage('Votre demande a bien été envoyée au partenaire. Elle est en attente de confirmation. Consultez « Mes réservations » pour suivre son statut.');
            reservationForm.reset();
            syncDeliveryFields();
        } catch (error) {
            showMessage(error.message);
        }
    });
}

const list = document.getElementById('my-reservations');
if (list) {
    const requestedStatus = new URLSearchParams(window.location.search).get('statut');
    if (statusFilter && [...statusFilter.options].some((option) => option.value === requestedStatus)) {
        statusFilter.value = requestedStatus;
    }
    loadReservations();
}
if (calendarRoot) {
    loadPartnerCalendar();
}

document.querySelectorAll('[data-reservation-action]').forEach((button) => {
    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            await sendRequest(
                `/api/reservations/${button.dataset.reservationId}/statut`,
                'PATCH',
                { statut: button.dataset.reservationAction }
            );
            location.reload();
        } catch (error) {
            showMessage(error.message);
            button.disabled = false;
        }
    });
});

async function loadReservations() {
    try {
        const reservations = await sendRequest('/api/reservations', 'GET');
        if (reservations.length === 0) {
            list.textContent = list.dataset.role === 'partenaire'
                ? 'Aucune location n’a encore été enregistrée.'
                : 'Vous n’avez pas encore de réservation.';
            if (filterCount) {
                filterCount.textContent = '0 réservation affichée';
            }
            return;
        }
        list.replaceChildren();
        if (list.dataset.role === 'partenaire') {
            renderPartnerReservations(reservations);
            return;
        }
        renderClientReservations(reservations);
    } catch (error) {
        list.textContent = error.message;
    }
}

function renderClientReservations(reservations) {
    const wrapper = document.createElement('div');
    wrapper.className = 'space-table-wrap reservation-table-wrap';
    const table = document.createElement('table');
    table.className = 'space-rentals-table client-rentals-table';
    const head = document.createElement('thead');
    const headRow = document.createElement('tr');
    ['Matériel', 'Début', 'Fin', 'Total', 'Partenaire', 'Statut', ''].forEach((label) => {
        const cell = document.createElement('th');
        cell.textContent = label;
        headRow.append(cell);
    });
    head.append(headRow);
    const body = document.createElement('tbody');

    reservations.forEach((reservation) => {
        const row = document.createElement('tr');
        const item = document.createElement('div');
        item.className = 'space-announce-product';
        if (reservation.photo) {
            const photo = document.createElement('img');
            photo.className = 'space-announce-thumb';
            photo.src = reservation.photo;
            photo.alt = '';
            item.append(photo);
        }
        const itemName = document.createElement('strong');
        itemName.textContent = reservation.objet;
        item.append(itemName);
        row.append(
            createCell(item),
            createCell(formatDate(reservation.date_debut)),
            createCell(formatDate(reservation.date_fin)),
            createCell(`${reservation.prix_total} MAD`),
            createCell(reservation.partenaire || 'Partenaire'),
        );
        const statusCell = document.createElement('td');
        const status = document.createElement('span');
        status.className = `space-status status-${reservation.statut}`;
        status.textContent = statusLabel(reservation.statut);
        statusCell.append(status);
        row.append(statusCell);

        const actionCell = document.createElement('td');
        const consult = document.createElement('button');
        consult.className = 'space-consult-button';
        consult.type = 'button';
        consult.textContent = 'Consulter';
        const dialog = clientReservationDialog(reservation);
        consult.addEventListener('click', () => dialog.showModal());
        actionCell.append(consult, dialog);
        row.append(actionCell);
        body.append(row);
    });

    table.append(head, body);
    wrapper.append(table);
    list.replaceChildren(wrapper);
}

function createCell(content) {
    const cell = document.createElement('td');
    if (content instanceof Node) {
        cell.append(content);
    } else {
        cell.textContent = content;
    }
    return cell;
}

function clientReservationDialog(reservation) {
    const dialog = document.createElement('dialog');
    dialog.className = 'space-detail-dialog';
    const titleId = `client-reservation-title-${reservation.id}`;
    dialog.setAttribute('aria-labelledby', titleId);

    const heading = document.createElement('div');
    heading.className = 'space-detail-heading';
    const title = document.createElement('h2');
    title.id = titleId;
    title.textContent = 'Détail de ma réservation';
    const closeForm = document.createElement('form');
    closeForm.method = 'dialog';
    const closeButton = document.createElement('button');
    closeButton.className = 'space-dialog-close';
    closeButton.type = 'submit';
    closeButton.textContent = '×';
    closeButton.setAttribute('aria-label', 'Fermer');
    closeForm.append(closeButton);
    heading.append(title, closeForm);

    const product = document.createElement('div');
    product.className = 'space-detail-product';
    if (reservation.photo) {
        const photo = document.createElement('img');
        photo.src = reservation.photo;
        photo.alt = reservation.objet;
        product.append(photo);
    } else {
        const placeholder = document.createElement('div');
        placeholder.className = 'space-image-empty';
        placeholder.textContent = '🎮';
        product.append(placeholder);
    }
    const details = document.createElement('div');
    const itemName = document.createElement('strong');
    itemName.textContent = reservation.objet;
    details.append(itemName);
    [
        `Partenaire : ${reservation.partenaire || 'Partenaire'}`,
        `Lieu : ${reservation.ville}`,
        `Période : du ${formatDate(reservation.date_debut)} au ${formatDate(reservation.date_fin)}`,
        `Prix par jour : ${reservation.prix_jour} MAD`,
        reservation.livraison
            ? `Frais de livraison : ${Number(reservation.frais_livraison).toFixed(2)} MAD`
            : '',
        `Total : ${reservation.prix_total} MAD`,
        `Statut : ${statusLabel(reservation.statut)}`,
        `Mode de remise : ${reservation.livraison ? 'Livraison' : 'Retrait sur place'}`,
        `État de remise : ${deliveryStatusLabel(reservation)}`,
        reservation.livraison && reservation.adresse_livraison
            ? `Adresse de livraison : ${reservation.adresse_livraison}`
            : '',
    ].filter(Boolean).forEach((text) => {
        const detail = document.createElement('span');
        detail.textContent = text;
        details.append(detail);
    });
    product.append(details);

    const actions = document.createElement('div');
    actions.className = 'space-detail-actions';
    addContactLink(actions, reservation.id);
    addReviewLink(actions, reservation);
    if (canCancelReservation(reservation)) {
        addStatusButton(actions, reservation.id, 'annulee', 'Annuler la réservation');
    }
    dialog.append(heading, product, actions);
    return dialog;
}

function clientProfileLink(clientId) {
    const link = document.createElement('a');
    link.className = 'space-text-link';
    link.href = `${appBase}/fiche-client?id=${encodeURIComponent(clientId)}`;
    link.textContent = 'Voir la fiche client';
    return link;
}

function addReviewLink(container, reservation) {
    const today = new Date().toLocaleDateString('sv-SE');
    const ended = reservation.statut === 'terminee'
        || (reservation.statut === 'en_cours' && reservation.date_fin < today);
    if (!ended) {
        return;
    }
    const link = document.createElement('a');
    link.className = 'p3-action';
    link.href = `${appBase}/evaluer?reservation=${encodeURIComponent(reservation.id)}`;
    link.textContent = 'Évaluer';
    container.append(link);
}

function addContactLink(container, reservationId) {
    const link = document.createElement('a');
    link.className = 'p3-action';
    link.href = `${appBase}/espace?reservation_id=${encodeURIComponent(reservationId)}#messages`;
    link.textContent = 'Contacter';
    container.append(link);
}

function formatDate(value) {
    const [year, month, day] = value.split('-');
    return `${day}/${month}/${year}`;
}

function renderPartnerReservations(reservations) {
    const wrapper = document.createElement('div');
    wrapper.className = 'space-table-wrap reservation-table-wrap';
    const table = document.createElement('table');
    table.className = 'space-rentals-table partner-rentals-table';
    const head = document.createElement('thead');
    const headRow = document.createElement('tr');
    ['Client', 'Objet', 'Début', 'Fin', 'Total', 'Statut', 'Remise', 'Premium', ''].forEach((label) => {
        const cell = document.createElement('th');
        cell.textContent = label;
        headRow.append(cell);
    });
    head.append(headRow);
    const body = document.createElement('tbody');

    reservations.forEach((reservation) => {
        const row = document.createElement('tr');
        const clientName = `${reservation.client_prenom || ''} ${reservation.client_nom || ''}`.trim()
            || reservation.client_surnom
            || 'Client';
        row.dataset.status = reservation.statut;
        row.dataset.search = normalizeText(`${clientName} ${reservation.objet}`);
        [
            clientName,
            reservation.objet,
            reservation.date_debut,
            reservation.date_fin,
            `${reservation.prix_total} MAD`,
            statusLabel(reservation.statut),
            deliverySummary(reservation),
            premiumSummary(reservation),
        ].forEach((value, index) => {
            const cell = document.createElement('td');
            cell.textContent = value;
            if (index === 5) {
                cell.replaceChildren();
                const status = document.createElement('span');
                status.className = `space-status status-${reservation.statut}`;
                status.textContent = statusLabel(reservation.statut);
                cell.append(status);
            }
            row.append(cell);
        });

        const actionCell = document.createElement('td');
        const consult = document.createElement('button');
        consult.className = 'space-consult-button';
        consult.type = 'button';
        consult.textContent = 'Consulter';
        const dialog = partnerReservationDialog(reservation);
        consult.addEventListener('click', () => dialog.showModal());
        actionCell.append(consult, dialog);
        row.append(actionCell);
        body.append(row);
    });

    table.append(head, body);
    wrapper.append(table);
    list.replaceChildren(wrapper);
    filterPartnerReservations();
}

function filterPartnerReservations() {
    if (!list || list.dataset.role !== 'partenaire') {
        return;
    }
    const selectedStatus = statusFilter?.value || '';
    const query = normalizeText(reservationSearch?.value || '');
    const rows = [...list.querySelectorAll('tbody tr')];
    let visibleCount = 0;
    rows.forEach((row) => {
        const matches = (!selectedStatus || row.dataset.status === selectedStatus)
            && (!query || row.dataset.search.includes(query));
        row.hidden = !matches;
        if (matches) {
            visibleCount += 1;
        }
    });

    if (filterCount) {
        filterCount.textContent = `${visibleCount} réservation${visibleCount === 1 ? '' : 's'} affichée${visibleCount === 1 ? '' : 's'}`;
    }
    const wrapper = list.querySelector('.reservation-table-wrap');
    let emptyMessage = list.querySelector('.reservation-filter-empty');
    if (visibleCount === 0 && rows.length > 0) {
        if (!emptyMessage) {
            emptyMessage = document.createElement('p');
            emptyMessage.className = 'space-empty reservation-filter-empty';
            emptyMessage.textContent = 'Aucune réservation ne correspond à ces filtres.';
            wrapper?.append(emptyMessage);
        }
    } else {
        emptyMessage?.remove();
    }
}

function partnerReservationDialog(reservation) {
    const dialog = document.createElement('dialog');
    dialog.className = 'space-detail-dialog';
    const titleId = `reservation-details-title-${reservation.id}`;
    dialog.setAttribute('aria-labelledby', titleId);

    const heading = document.createElement('div');
    heading.className = 'space-detail-heading';
    const title = document.createElement('h2');
    title.id = titleId;
    title.textContent = 'Détail de la location';
    const closeForm = document.createElement('form');
    closeForm.method = 'dialog';
    const closeButton = document.createElement('button');
    closeButton.className = 'space-dialog-close';
    closeButton.type = 'submit';
    closeButton.textContent = '×';
    closeButton.setAttribute('aria-label', 'Fermer');
    closeForm.append(closeButton);
    heading.append(title, closeForm);

    const product = document.createElement('div');
    product.className = 'space-detail-product';
    if (reservation.photo) {
        const photo = document.createElement('img');
        photo.src = reservation.photo;
        photo.alt = reservation.objet;
        product.append(photo);
    } else {
        const placeholder = document.createElement('div');
        placeholder.className = 'space-image-empty';
        placeholder.textContent = '🎮';
        product.append(placeholder);
    }
    const productDetails = document.createElement('div');
    const itemName = document.createElement('strong');
    itemName.textContent = reservation.objet;
    productDetails.append(itemName);
    [
        `Lieu : ${reservation.ville}`,
        `Prix : ${reservation.prix_jour} MAD / jour`,
        reservation.livraison
            ? `Frais de livraison : ${Number(reservation.frais_livraison).toFixed(2)} MAD`
            : '',
        `Du ${reservation.date_debut} au ${reservation.date_fin}`,
        `Total : ${reservation.prix_total} MAD`,
        `Statut : ${statusLabel(reservation.statut)}`,
        `Mode de remise : ${reservation.livraison ? 'Livraison' : 'Retrait sur place'}`,
        `État de remise : ${deliveryStatusLabel(reservation)}`,
    ].forEach((text) => {
        const detail = document.createElement('span');
        detail.textContent = text;
        productDetails.append(detail);
    });
    product.append(productDetails);

    const client = document.createElement('div');
    client.className = 'space-detail-client';
    const clientHeading = document.createElement('h3');
    clientHeading.textContent = 'Informations du client';
    client.append(clientHeading);
    const fullName = `${reservation.client_prenom || ''} ${reservation.client_nom || ''}`.trim()
        || reservation.client_surnom
        || 'Client';
    [
        reservation.coordonnees_visibles ? `Nom : ${fullName}` : '',
        reservation.client_surnom ? `Pseudo : ${reservation.client_surnom}` : '',
        reservation.client_email ? `E-mail : ${reservation.client_email}` : '',
        reservation.client_telephone ? `Téléphone : ${reservation.client_telephone}` : '',
        reservation.livraison && reservation.adresse_livraison
            ? `Adresse de livraison : ${reservation.adresse_livraison}`
            : '',
        reservation.coordonnees_visibles
            ? ''
            : 'Les coordonnées sont disponibles uniquement pour une réservation confirmée.'
    ].filter(Boolean).forEach((text) => {
        const detail = document.createElement('p');
        detail.textContent = text;
        client.append(detail);
    });
    client.append(clientProfileLink(reservation.client_id));

    const actions = document.createElement('div');
    actions.className = 'space-detail-actions';
    addContactLink(actions, reservation.id);
    addReviewLink(actions, reservation);
    if (reservation.statut === 'en_attente') {
        addStatusButton(actions, reservation.id, 'confirmee', 'Confirmer');
        addStatusButton(actions, reservation.id, 'refusee', 'Refuser');
    }
    if (reservation.statut === 'confirmee'
        && reservation.date_debut <= todayIso()
        && reservation.etat_remise === 'effectuee') {
        addStatusButton(actions, reservation.id, 'en_cours', 'Démarrer la location');
    }
    if (reservation.statut === 'en_cours' && reservation.date_fin <= todayIso()) {
        addStatusButton(actions, reservation.id, 'terminee', 'Terminer la location');
    }
    if (canCancelReservation(reservation)) {
        addStatusButton(actions, reservation.id, 'annulee', 'Annuler');
    }

    dialog.append(heading, product, client);
    if (['confirmee', 'en_cours'].includes(reservation.statut)) {
        appendDeliveryActions(dialog, reservation);
    }
    appendPremiumInfo(dialog, reservation);
    dialog.append(actions);
    return dialog;
}

function appendDeliveryActions(dialog, reservation) {
    if (!['confirmee', 'en_cours'].includes(reservation.statut)
        || reservation.etat_remise === 'effectuee') {
        return;
    }
    const actions = document.createElement('div');
    actions.className = 'space-detail-actions';
    const deliveryStatus = reservation.etat_remise || 'a_preparer';
    if (reservation.livraison) {
        if (deliveryStatus === 'a_preparer') {
            addDeliveryButton(actions, reservation.id, 'en_cours', 'Marquer en livraison');
        } else if (deliveryStatus === 'en_cours') {
            addDeliveryButton(actions, reservation.id, 'effectuee', 'Confirmer la livraison');
        }
    } else if (deliveryStatus === 'a_preparer') {
        addDeliveryButton(actions, reservation.id, 'prete', 'Marquer prêt pour retrait');
        addDeliveryButton(actions, reservation.id, 'effectuee', 'Confirmer le retrait');
    } else if (deliveryStatus === 'prete') {
        addDeliveryButton(actions, reservation.id, 'effectuee', 'Confirmer le retrait');
    }
    if (actions.childElementCount > 0) {
        const heading = document.createElement('h3');
        heading.className = 'space-detail-subheading';
        heading.textContent = 'Suivi de la remise';
        dialog.append(heading, actions);
    }
}

function appendPremiumInfo(dialog, reservation) {
    const section = document.createElement('div');
    section.className = 'space-detail-client';
    const heading = document.createElement('h3');
    heading.textContent = 'Mise en avant Premium';
    const isPremium = Number(reservation.est_premium) === 1;
    const summary = document.createElement('p');
    summary.textContent = premiumSummary(reservation);
    section.append(heading, summary);

    if (reservation.annonce_statut === 'active') {
        const form = document.createElement('form');
        form.className = 'reservation-premium-form';
        const label = document.createElement('label');
        label.textContent = 'Durée de mise en avant';
        const duration = document.createElement('select');
        duration.name = 'duree';
        duration.required = true;
        [
            ['7', '7 jours'],
            ['15', '15 jours'],
            ['30', '1 mois (30 jours)'],
        ].forEach(([value, text]) => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = text;
            duration.append(option);
        });
        label.append(duration);
        const button = document.createElement('button');
        button.className = 'button primary';
        button.type = 'submit';
        button.textContent = isPremium ? 'Prolonger Premium' : 'Activer Premium';
        form.append(label, button);
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            button.disabled = true;
            try {
                await sendRequest(`/api/premium/${reservation.annonce_id}`, 'POST', {
                    duree: Number(duration.value),
                });
                await loadReservations();
            } catch (error) {
                showMessage(error.message);
                button.disabled = false;
            }
        });
        section.append(form);
    }
    dialog.append(section);
}

function statusLabel(status) {
    const labels = {
        en_attente: 'En attente',
        confirmee: 'Confirmée',
        en_cours: 'En cours',
        terminee: 'Terminée',
        refusee: 'Refusée',
        annulee: 'Annulée',
    };
    return labels[status] || status;
}

function deliveryStatusLabel(reservation) {
    const labels = reservation.livraison
        ? { a_preparer: 'À préparer', en_cours: 'En livraison', effectuee: 'Livrée' }
        : { a_preparer: 'À préparer', prete: 'Prêt pour retrait', effectuee: 'Retirée' };
    return labels[reservation.etat_remise || 'a_preparer'] || 'À préparer';
}

function deliverySummary(reservation) {
    return `${reservation.livraison ? 'Livraison' : 'Retrait'} · ${deliveryStatusLabel(reservation)}`;
}

function canCancelReservation(reservation) {
    return ['en_attente', 'confirmee'].includes(reservation.statut)
        && reservation.etat_remise !== 'effectuee'
        && !(reservation.livraison && reservation.etat_remise === 'en_cours');
}

function premiumSummary(reservation) {
    if (Number(reservation.est_premium) === 1) {
        return `Premium · jusqu’au ${reservation.premium_fin}`;
    }
    if (reservation.premium_fin && reservation.premium_fin >= todayIso()) {
        return `Inactif · jusqu’au ${reservation.premium_fin}`;
    }
    if (reservation.premium_fin) {
        return `Expiré · ${reservation.premium_fin}`;
    }
    return 'Normale';
}

function normalizeText(value) {
    return value.toLocaleLowerCase('fr').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

function todayIso() {
    const today = new Date();
    return `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
}

function addDeliveryButton(container, reservationId, status, label) {
    const button = document.createElement('button');
    button.className = 'p3-action';
    button.type = 'button';
    button.textContent = label;
    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            await sendRequest(`/api/reservations/${reservationId}/remise`, 'PATCH', {
                etat_remise: status,
            });
            await loadReservations();
        } catch (error) {
            showMessage(error.message);
            button.disabled = false;
        }
    });
    container.append(button);
}

async function addStatusButton(card, reservationId, status, label) {
    const button = document.createElement('button');
    button.className = 'p3-action';
    button.textContent = label;
    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            await sendRequest('/api/reservations/' + reservationId + '/statut', 'PATCH', { statut: status });
            await loadReservations();
            if (calendarRoot) {
                await loadPartnerCalendar();
            }
        } catch (error) {
            showMessage(error.message);
            button.disabled = false;
        }
    });
    card.append(button);
}

async function loadPartnerCalendar() {
    try {
        const annonces = await sendRequest('/api/reservations/calendar', 'GET');
        if (annonces.length === 0) {
            calendarRoot.textContent = 'Aucune annonce à afficher dans le calendrier.';
            return;
        }

        let selectedAnnonceId = String(annonces[0].annonce_id);
        let displayedMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
        const weekdays = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

        function renderCalendar() {
            const annonce = annonces.find((item) => String(item.annonce_id) === selectedAnnonceId);
            if (!annonce) {
                return;
            }
            calendarRoot.replaceChildren();

            const toolbar = document.createElement('div');
            toolbar.className = 'reservation-calendar-toolbar';
            const itemSelect = document.createElement('select');
            itemSelect.setAttribute('aria-label', 'Choisir un objet');
            annonces.forEach((item) => {
                const option = document.createElement('option');
                option.value = String(item.annonce_id);
                option.textContent = `${item.objet}${item.annonce_statut === 'archivee' ? ' · Archivée' : ''}`;
                option.selected = option.value === selectedAnnonceId;
                itemSelect.append(option);
            });
            itemSelect.addEventListener('change', () => {
                selectedAnnonceId = itemSelect.value;
                renderCalendar();
            });

            const monthControls = document.createElement('div');
            const monthLabel = document.createElement('h3');
            monthLabel.textContent = new Intl.DateTimeFormat('fr-FR', {
                month: 'long',
                year: 'numeric',
            }).format(displayedMonth);
            const previous = document.createElement('button');
            previous.type = 'button';
            previous.textContent = '‹';
            previous.setAttribute('aria-label', 'Mois précédent');
            previous.addEventListener('click', () => {
                displayedMonth = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth() - 1, 1);
                renderCalendar();
            });
            const next = document.createElement('button');
            next.type = 'button';
            next.textContent = '›';
            next.setAttribute('aria-label', 'Mois suivant');
            next.addEventListener('click', () => {
                displayedMonth = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth() + 1, 1);
                renderCalendar();
            });
            monthControls.append(previous, monthLabel, next);
            toolbar.append(itemSelect, monthControls);
            calendarRoot.append(toolbar);

            const grid = document.createElement('div');
            grid.className = 'reservation-calendar-grid';
            weekdays.forEach((weekday) => {
                const heading = document.createElement('div');
                heading.className = 'reservation-calendar-weekday';
                heading.textContent = weekday;
                grid.append(heading);
            });

            const monthStart = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth(), 1);
            const monthLength = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth() + 1, 0).getDate();
            const offset = (monthStart.getDay() + 6) % 7;
            const cellCount = Math.ceil((offset + monthLength) / 7) * 7;
            for (let index = 0; index < cellCount; index += 1) {
                const date = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth(), index - offset + 1);
                const day = document.createElement('div');
                day.className = 'reservation-calendar-day';
                const dayNumber = document.createElement('span');
                const isoDate = dateToIso(date);
                const booking = annonce.reservations.find((reservation) =>
                    isoDate >= reservation.date_debut && isoDate <= reservation.date_fin
                );
                const withinAvailability = annonce.annonce_statut === 'active'
                    && isoDate >= annonce.date_disponibilite
                    && (!annonce.date_fin_disponibilite || isoDate <= annonce.date_fin_disponibilite)
                    && isoDate >= todayIso();

                dayNumber.textContent = String(date.getDate());
                day.append(dayNumber);
                if (date.getMonth() !== displayedMonth.getMonth()) {
                    day.classList.add('is-outside');
                } else if (booking) {
                    day.classList.add('is-blocked');
                    const label = document.createElement('small');
                    label.textContent = booking.statut === 'en_attente' ? 'Demande' : 'Réservé';
                    day.append(label);
                    day.title = `Période ${statusLabel(booking.statut).toLowerCase()}`;
                } else if (withinAvailability) {
                    day.classList.add('is-available');
                    const label = document.createElement('small');
                    label.textContent = 'Disponible';
                    day.append(label);
                } else {
                    day.classList.add('is-outside');
                    const label = document.createElement('small');
                    label.textContent = 'Indisponible';
                    day.append(label);
                }
                if (isoDate === todayIso()) {
                    day.classList.add('is-today');
                }
                grid.append(day);
            }
            calendarRoot.append(grid);

            const legend = document.createElement('div');
            legend.className = 'reservation-calendar-legend';
            [
                ['legend-available', 'Disponible'],
                ['legend-reserved', 'Réservé ou demande en attente'],
                ['legend-unavailable', 'Hors disponibilité'],
            ].forEach(([className, label]) => {
                const item = document.createElement('span');
                const swatch = document.createElement('i');
                swatch.className = className;
                item.append(swatch, document.createTextNode(label));
                legend.append(item);
            });
            calendarRoot.append(legend);
        }

        renderCalendar();
    } catch (error) {
        calendarRoot.textContent = error.message;
    }
}

function dateToIso(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}
})();
