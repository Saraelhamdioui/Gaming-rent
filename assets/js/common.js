'use strict';

// Outils partagés par les pages du module annonces.
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const appBase = document.querySelector('meta[name="app-base"]')?.content ?? '';

// Appel de l'API : JSON ou FormData, jeton CSRF sur les écritures.
async function api(method, url, body) {
    const headers = { Accept: 'application/json' };
    const options = { method, headers, credentials: 'same-origin', cache: 'no-store' };
    if (method !== 'GET') {
        headers['X-CSRF-Token'] = csrfToken;
    }
    if (body instanceof FormData) {
        options.body = body;
    } else if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    const apiUrl = url.startsWith('/') ? `${appBase}${url}` : url;
    const response = await fetch(apiUrl, options);
    if (response.status === 401) {
        location.replace(`${appBase}/connexion`);
        throw new Error('Session expirée.');
    }
    const result = await response.json();
    if (!response.ok || !result.success) {
        throw new Error([result.message || 'Requête refusée.', ...Object.values(result.details || {})].join('\n'));
    }
    return result.data;
}

// Créer un élément DOM sans innerHTML : le texte reste du texte (pas de XSS).
function el(tag, props = {}, ...children) {
    const node = Object.assign(document.createElement(tag), props);
    node.append(...children);
    return node;
}

function showMessage(box, text, type = 'error') {
    box.textContent = text;
    box.className = `message ${type}`;
    box.hidden = false;
}

// Remplir une liste déroulante ; items = [{ value, label }].
function fillSelect(select, items, placeholder) {
    select.replaceChildren(el('option', { value: '', textContent: placeholder }));
    for (const item of items) {
        select.append(el('option', { value: item.value, textContent: item.label }));
    }
}

// Catégories et villes proposées dans les filtres et le formulaire.
async function loadChoices(categorySelect, citySelect, placeholders) {
    const { categories, villes } = await api('GET', '/api/catalogue/filtres');
    fillSelect(categorySelect, categories.map(c => ({ value: c.id, label: c.nom })), placeholders.category);
    fillSelect(citySelect, villes.map(v => ({ value: v.nom, label: v.nom })), placeholders.city);
}

const formatPrice = price => `${Number(price).toLocaleString('fr-FR')} DH / jour`;
const formatDate = iso => new Date(`${iso}T00:00:00`).toLocaleDateString('fr-FR');

function availabilityText(annonce) {
    const from = formatDate(annonce.date_disponibilite);
    const start = `${from}${annonce.heure_disponibilite ? ` à ${annonce.heure_disponibilite.slice(0, 8)}` : ''}`;
    const end = annonce.date_fin_disponibilite
        ? `${formatDate(annonce.date_fin_disponibilite)}${annonce.heure_fin_disponibilite ? ` à ${annonce.heure_fin_disponibilite.slice(0, 8)}` : ''}`
        : '';
    return annonce.date_fin_disponibilite
        ? `Disponible du ${start} au ${end}`
        : `Disponible à partir du ${start}`;
}

// Carte d'une annonce ; actions = éléments ajoutés en bas (boutons).
function annonceCard(annonce, actions = []) {
    const photo = annonce.photo
        ? el('img', { src: annonce.photo, alt: annonce.nom, loading: 'lazy' })
        : el('div', { className: 'photo-empty', textContent: 'Pas de photo' });
    const discountPercentage = Number(annonce.remise_pourcentage) || 0;
    const discountedPrice = Math.round(
        Number(annonce.prix_jour) * 100 * (100 - discountPercentage) / 100
    ) / 100;
    const price = discountPercentage > 0
        ? el('div', { className: 'price is-discounted' },
            el('del', { textContent: formatPrice(annonce.prix_jour) }),
            el('strong', { textContent: formatPrice(discountedPrice) }),
            el('span', { textContent: `-${discountPercentage}% avec Premium` })
        )
        : el('div', { className: 'price', textContent: formatPrice(annonce.prix_jour) });

    const body = el('div', {},
        el('h3', { textContent: annonce.nom }),
        el('div', { className: 'meta', textContent: `${annonce.categorie} · ${annonce.ville}` }),
        el('div', { className: 'meta', textContent: availabilityText(annonce) }),
        price,
        el('div', {
            className: 'meta',
            textContent: Number(annonce.frais_livraison) > 0
                ? `Livraison à domicile : ${Number(annonce.frais_livraison).toLocaleString('fr-FR')} MAD / réservation`
                : 'Retrait sur place gratuit'
        })
    );
    if (annonce.statut === 'archivee') {
        body.prepend(el('span', { className: 'badge archived', textContent: 'Archivée' }));
    }
    if (actions.length) {
        body.append(el('div', { className: 'card-actions' }, ...actions));
    }
    return el('article', { className: 'annonce-card' }, photo, body);
}