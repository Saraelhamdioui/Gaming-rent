'use strict';

const filtersForm = document.getElementById('filters');
const resultsBox = document.getElementById('results');
const countBox = document.getElementById('results-count');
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


// Un repère par position : les annonces d'une même ville partagent son popup.
function showOnMap(annonces) {
    markers.clearLayers();
    const places = {};
    for (const annonce of annonces) {
        if (annonce.latitude !== null) {
            (places[`${annonce.latitude},${annonce.longitude}`] ??= []).push(annonce);
        }
    }

    const points = Object.values(places).map(group => {
        const popup = el('div', {},
            el('strong', { textContent: group[0].ville }),
            ...group.map(a => el('div', { textContent: `${a.nom} — ${formatPrice(a.prix_jour)}` }))
        );
        const marker = L.marker([group[0].latitude, group[0].longitude]).bindPopup(popup);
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

function showList(annonces) {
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
    countBox.textContent = `${annonces.length} annonce(s)`;
    if (annonces.length === 0) {
        resultsBox.append(el('p', { className: 'meta', textContent: 'Aucune annonce ne correspond à votre recherche.' }));
    }
}

async function search() {
    messageBox.hidden = true;
    const query = new URLSearchParams([...new FormData(filtersForm)].filter(([, value]) => value !== ''));
    try {
        const annonces = await api('GET', `/api/catalogue?${query}`);
        showList(annonces);
        showOnMap(annonces);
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