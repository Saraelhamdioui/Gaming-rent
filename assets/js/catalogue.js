'use strict';

const filtersForm = document.getElementById('filters');
const resultsBox = document.getElementById('results');
const countBox = document.getElementById('results-count');
const paginationBox = document.getElementById('results-pagination');
const messageBox = document.getElementById('message');
const appRole = document.querySelector('meta[name="app-role"]')?.content ?? '';
let map;
let markers;


function initMap() {
    map = L.map('map').setView([31.8, -7.1], 5);

    L.tileLayer('https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png', {
        minZoom: 1,
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors | Tiles courtesy of HOT'
    }).addTo(map);

    markers = L.layerGroup().addTo(map);
}


// ---------------------------------------------------------------------------
// Popups de la carte
// ---------------------------------------------------------------------------
// La liste « carte » de l'API ne contient ni photo, ni catégorie, ni note. Ces champs
// viennent des pages de résultats de /api/catalogue : on les garde par annonce_id pour
// compléter les popups, sans modifier l'API.
const annonceDetails = new Map();
const MAX_DETAIL_PAGES = 15;
let detailsKey = null;
let detailsToken = 0;

// Survol (souris) : le popup s'ouvre au passage sur le repère ; au tactile, il s'ouvre au tap.
const hoverMedia = window.matchMedia('(hover: hover) and (pointer: fine)');
const HOVER_CLOSE_DELAY = 280; // ms laissées pour aller du repère vers le popup
let hoverTimer = null;

const POPUP_OPTIONS = {
    className: 'gr-popup',
    minWidth: 0,
    maxWidth: 340,
    autoPanPaddingTopLeft: [40, 10], // laisse les boutons +/- visibles
    autoPanPaddingBottomRight: [8, 10],
};

function cancelHoverClose() {
    clearTimeout(hoverTimer);
    hoverTimer = null;
}

function scheduleHoverClose(marker) {
    cancelHoverClose();
    hoverTimer = setTimeout(() => marker.closePopup(), HOVER_CLOSE_DELAY);
}

function bindHoverPopup(marker) {
    // Le clic par défaut de Leaflet bascule ouvert/fermé : avec le survol il refermerait le popup.
    marker.off('click', marker._openPopup, marker);
    marker.on('click', () => {
        if (!marker.isPopupOpen()) {
            marker.openPopup();
        } else if (!hoverMedia.matches) {
            marker.closePopup(); // tactile : un second tap referme
        }
        cancelHoverClose();
    });
    marker.on('mouseover', () => {
        if (hoverMedia.matches) {
            cancelHoverClose();
            if (!marker.isPopupOpen()) {
                marker.openPopup();
            }
        }
    });
    marker.on('mouseout', () => {
        if (hoverMedia.matches) {
            scheduleHoverClose(marker);
        }
    });
    marker.on('popupopen', ({ popup }) => {
        const node = popup.getElement();
        if (node && !node._hoverBound) {
            node._hoverBound = true;
            node.addEventListener('mouseenter', () => hoverMedia.matches && cancelHoverClose());
            node.addEventListener('mouseleave', () => hoverMedia.matches && scheduleHoverClose(marker));
        }
    });
}

const isPremium = annonce => Number(annonce.est_premium) === 1 || Number(annonce.remise_pourcentage) > 0;
const shortDate = iso => new Date(`${iso}T00:00:00`).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit' });
const money = value => `${Number(value).toLocaleString('fr-FR')} DH`;

// Le popup mène à la fiche de l'annonce et à ses notes (la réservation s'y fait via « Réserver »).
function annonceUrl(annonce) {
    return `${appBase}/avis-annonce?id=${encodeURIComponent(annonce.annonce_id)}`;
}

// Transition « Page Swipe » : un rideau violet glisse de droite à gauche, puis on change de page.
function swipeTo(event) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }
    event.preventDefault();
    if (document.querySelector('.gr-swipe')) {
        return;
    }
    const url = event.currentTarget.href;
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.body.append(el('div', { className: 'gr-swipe' }));
    document.body.classList.add('is-swiping');
    window.setTimeout(() => { location.href = url; }, still ? 0 : 480);
}
// Retour arrière depuis le cache du navigateur : on retire le rideau.
window.addEventListener('pageshow', () => {
    document.querySelector('.gr-swipe')?.remove();
    document.body.classList.remove('is-swiping');
});

function rememberDetails(annonces) {
    for (const annonce of annonces) {
        annonceDetails.set(annonce.annonce_id, annonce);
    }
}

function refreshPopups() {
    document.querySelectorAll('.gr-pop-card').forEach(card => card._refresh?.());
}

// Charge en arrière-plan les autres pages du même filtre pour récupérer leurs photos.
async function loadOtherPages(filtersKey, loadedPage, pages, token) {
    for (let page = 1; page <= Math.min(pages, MAX_DETAIL_PAGES); page += 1) {
        if (page === loadedPage) {
            continue;
        }
        if (token !== detailsToken) {
            return;
        }
        try {
            const query = new URLSearchParams(filtersKey);
            query.set('page', String(page));
            const result = await api('GET', `/api/catalogue?${query}`);
            if (token !== detailsToken) {
                return;
            }
            rememberDetails(result.annonces);
            refreshPopups();
        } catch {
            return; // les popups restent utilisables sans photo
        }
    }
}

function keepDetails(filtersKey, result) {
    if (filtersKey !== detailsKey) {
        detailsKey = filtersKey;
        detailsToken += 1;
        annonceDetails.clear();
        rememberDetails(result.annonces);
        loadOtherPages(filtersKey, result.page, result.pages, detailsToken);
    } else {
        rememberDetails(result.annonces);
    }
    refreshPopups();
}

function popupStat(value, label, title = '') {
    return el('div', { className: 'gr-pop-stat', title },
        el('span', { className: 'gr-pop-sv', textContent: value }),
        el('span', { className: 'gr-pop-sl', textContent: label })
    );
}

// Une carte par annonce : verre violet par défaut, design doré animé si Premium.
function popupCard(annonce, index, total, step, show) {
    const photo = el('div', { className: 'gr-pop-photo' });
    const badge = el('span', { className: 'gr-pop-badge', textContent: '★ Premium', hidden: true });
    const frame = el('div', { className: 'gr-pop-frame' }, photo, el('div', { className: 'gr-pop-scrim' }), badge);

    if (total > 1) {
        const arrow = (side, text, label, delta) => {
            const button = el('button', { type: 'button', className: `gr-pop-arrow gr-pop-arrow-${side}`, textContent: text });
            button.setAttribute('aria-label', label);
            button.addEventListener('click', () => step(delta));
            return button;
        };
        const dots = el('div', { className: 'gr-pop-dots' });
        for (let j = 0; j < total; j += 1) {
            const dot = el('button', { type: 'button', className: 'gr-pop-dot' });
            dot.setAttribute('aria-label', `Annonce ${j + 1} sur ${total}`);
            dot.setAttribute('aria-current', j === index ? 'true' : 'false');
            dot.addEventListener('click', () => show(j));
            dots.append(dot);
        }
        frame.append(arrow('prev', '‹', 'Annonce précédente', -1), arrow('next', '›', 'Annonce suivante', 1), dots);
    }

    const title = el('h3', { className: 'gr-pop-title', textContent: annonce.nom });
    const sub = el('p', { className: 'gr-pop-sub' });
    const price = el('div', { className: 'gr-pop-price' });
    const stats = el('div', { className: 'gr-pop-stats' });
    const link = el('a', { className: 'gr-pop-btn', href: annonceUrl(annonce), textContent: "Consulter l'annonce" });
    link.addEventListener('click', swipeTo);
    const body = el('div', { className: 'gr-pop-body' }, title, sub, price, stats, link);

    const card = el('article', { className: 'gr-pop-card', hidden: index !== 0 }, frame, body);
    card.setAttribute('aria-label', annonce.nom);

    // Les données de la carte (prix, dates, position) priment ; le cache complète le reste.
    card._refresh = () => {
        const extra = annonceDetails.get(annonce.annonce_id) ?? {};
        const premium = isPremium({ ...extra, ...annonce });
        card.classList.toggle('is-premium', premium);
        badge.hidden = !premium;

        const src = extra.photo || '';
        if (photo.dataset.src !== src) {
            photo.dataset.src = src;
            const empty = () => el('span', { className: 'gr-pop-nophoto', textContent: 'Pas de photo' });
            photo.replaceChildren(src
                ? el('img', { src, alt: annonce.nom, loading: 'lazy', decoding: 'async', onerror: event => event.target.replaceWith(empty()) })
                : empty());
        }

        sub.textContent = [extra.categorie, annonce.ville].filter(Boolean).join(' · ');

        const discount = Number(annonce.remise_pourcentage) || 0;
        const base = Number(annonce.prix_jour);
        const final = discount > 0 ? Math.round(base * 100 * (100 - discount) / 100) / 100 : base;
        price.replaceChildren(
            el('strong', { textContent: money(final) }),
            el('span', { textContent: '/ jour' }),
            ...(discount > 0
                ? [el('del', { textContent: money(base) }), el('em', { textContent: `-${discount}% Premium` })]
                : [])
        );

        const from = shortDate(annonce.date_disponibilite);
        const items = [popupStat(
            annonce.date_fin_disponibilite ? `${from} – ${shortDate(annonce.date_fin_disponibilite)}` : `Dès le ${from}`,
            'Disponibilité',
            availabilityText(annonce)
        )];
        if (extra.frais_livraison !== undefined) {
            const fee = Number(extra.frais_livraison);
            items.push(fee > 0 ? popupStat(money(fee).replace('DH', 'MAD'), 'Livraison') : popupStat('Gratuit', 'Retrait'));
        }
        if (extra.note_objet) {
            items.push(popupStat(`★ ${Number(extra.note_objet).toFixed(1)}`, 'Note'));
        }
        stats.replaceChildren(...items);
    };
    card._refresh();
    return card;
}

function buildPopup(group) {
    const cards = [];
    let current = 0;
    const show = (to) => {
        current = (to + group.length) % group.length;
        cards.forEach((card, i) => { card.hidden = i !== current; });
    };
    const step = delta => show(current + delta);
    group.forEach((annonce, i) => cards.push(popupCard(annonce, i, group.length, step, show)));

    const root = el('div', { className: 'gr-pop' }, ...cards);
    root.addEventListener('keydown', (event) => {
        if (group.length > 1 && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
            event.preventDefault();
            event.stopPropagation(); // sinon la carte se déplace
            step(event.key === 'ArrowRight' ? 1 : -1);
        }
    });
    // Reflet du verre qui suit le pointeur (comme sur les autres surfaces Liquid Glass).
    // Les cartes Premium s'inclinent aussi légèrement en 3D (souris uniquement).
    root.addEventListener('pointermove', (event) => {
        const card = event.target.closest('.gr-pop-card');
        if (card) {
            const box = card.getBoundingClientRect();
            card.style.setProperty('--x', `${event.clientX - box.left}px`);
            card.style.setProperty('--y', `${event.clientY - box.top}px`);
            if (card.classList.contains('is-premium') && event.pointerType !== 'touch') {
                const px = (event.clientX - box.left) / box.width - 0.5;
                const py = (event.clientY - box.top) / box.height - 0.5;
                root.dataset.tilt = '';
                root.style.setProperty('--rx', `${(-py * 9).toFixed(2)}deg`);
                root.style.setProperty('--ry', `${(px * 11).toFixed(2)}deg`);
            }
        }
    });
    root.addEventListener('pointerleave', () => {
        root.style.setProperty('--rx', '0deg');
        root.style.setProperty('--ry', '0deg');
    });
    return root;
}

// Un repère par position : les annonces d'une même ville partagent son popup
// (une carte par annonce, on passe de l'une à l'autre avec les flèches).
function showOnMap(annonces) {
    markers.clearLayers();
    const places = {};
    for (const annonce of annonces) {
        if (annonce.latitude !== null) {
            (places[`${annonce.latitude},${annonce.longitude}`] ??= []).push(annonce);
        }
    }

    const points = Object.values(places).map(group => {
        const marker = L.marker([group[0].latitude, group[0].longitude]).bindPopup(() => buildPopup(group), POPUP_OPTIONS);
        bindHoverPopup(marker);
        markers.addLayer(marker);
        return marker.getLatLng();
    });
    if (points.length) {
        map.fitBounds(L.latLngBounds(points).pad(0.3), { maxZoom: 11 });
    }
}

function reviewsLink(annonce) {
    const note = (value) => (value ? `★ ${Number(value).toFixed(1)}` : 'aucune note');
    return el('a', {
        className: 'button outline small',
        href: `${appBase}/avis-annonce?id=${encodeURIComponent(annonce.annonce_id)}`,
        textContent: `Objet ${note(annonce.note_objet)} · Partenaire ${note(annonce.note_partenaire)}`,
    });
}

function showPagination(page, pages) {
    paginationBox.replaceChildren();
    paginationBox.hidden = pages <= 1;
    if (pages <= 1) {
        return;
    }

    const previous = el('button', {
        className: 'button outline small',
        type: 'button',
        textContent: 'Précédent',
        disabled: page <= 1,
    });
    previous.addEventListener('click', () => search(page - 1));

    const next = el('button', {
        className: 'button outline small',
        type: 'button',
        textContent: 'Suivant',
        disabled: page >= pages,
    });
    next.addEventListener('click', () => search(page + 1));

    paginationBox.append(
        previous,
        el('span', { textContent: `Page ${page} sur ${pages}` }),
        next
    );
}

function showList(annonces, total, page, pages) {
    resultsBox.replaceChildren(...annonces.map(annonce => {
        if (appRole !== 'client') {
            return annonceCard(annonce, [reviewsLink(annonce)]);
        }
        const reserveLink = el('a', {
            className: 'button primary small',
            href: `${appBase}/reserver?annonce_id=${encodeURIComponent(annonce.annonce_id)}`,
            textContent: 'Réserver',
        });
        const messageLink = el('a', {
            className: 'button outline small',
            href: `${appBase}/espace?annonce_id=${encodeURIComponent(annonce.annonce_id)}#messages`,
            textContent: 'Contacter le partenaire',
        });
        return annonceCard(annonce, [reviewsLink(annonce), messageLink, reserveLink]);
    }));
    countBox.textContent = `${total} annonce(s) au total`;
    showPagination(page, pages);
    if (annonces.length === 0) {
        resultsBox.append(el('p', { className: 'meta', textContent: 'Aucune annonce ne correspond à votre recherche.' }));
    }
}

async function search(page = 1) {
    messageBox.hidden = true;
    const query = new URLSearchParams([...new FormData(filtersForm)].filter(([, value]) => value !== ''));
    const filtersKey = query.toString();
    query.set('page', String(page));
    try {
        const result = await api('GET', `/api/catalogue?${query}`);
        keepDetails(filtersKey, result);
        showList(result.annonces, result.total, result.page, result.pages);
        showOnMap(result.carte);
    } catch (error) {
        showMessage(messageBox, error.message);
    }
}

// Lien depuis l'accueil : /annonces?categorie=Jeux vidéo
function preselectCategory() {
    const name = new URLSearchParams(location.search).get('categorie');
    const option = [...filtersForm.elements.categorie_id.options].find(o => o.textContent === name);
    if (option) {
        filtersForm.elements.categorie_id.value = option.value;
    }
}

filtersForm.addEventListener('submit', event => {
    event.preventDefault();
    search();
});

initMap();
loadChoices(filtersForm.elements.categorie_id, filtersForm.elements.ville, { category: 'Toutes', city: 'Toutes' })
    .then(preselectCategory)
    .then(search)
    .catch(error => showMessage(messageBox, error.message));