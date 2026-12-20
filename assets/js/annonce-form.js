'use strict';

const MAX_PHOTOS = 5;
const FIELDS = [
    'objet',
    'description',
    'categorie_id',
    'ville',
    'prix_jour',
    'frais_livraison',
    'date_disponibilite',
    'date_fin_disponibilite',
];

const form = document.getElementById('annonce-form');
const messageBox = document.getElementById('message');
const photoList = document.getElementById('photo-list');
const photoInput = form.elements['photos[]'];
const typeInputs = Array.from(form.querySelectorAll('[name="type_annonce"]'));
const premiumDurationField = document.getElementById('premium-duration-field');
const typeNote = document.getElementById('announcement-type-note');
let annonceId = new URLSearchParams(location.search).get('id');
let premiumActivated = false;

function selectedAnnonceType() {
    return form.querySelector('[name="type_annonce"]:checked')?.value ?? 'normal';
}

typeInputs.forEach((input) => {
    input.addEventListener('change', () => {
        premiumDurationField.hidden = selectedAnnonceType() !== 'premium';
    });
});

function displayPhotos(photos) {
    photoList.replaceChildren();

    for (const photo of photos) {
        const image = el('img', {
            src: photo.chemin,
            alt: 'Photo de l’objet',
            loading: 'lazy',
        });
        const removeButton = el('button', {
            type: 'button',
            textContent: '×',
            title: 'Supprimer cette photo',
            'aria-label': 'Supprimer cette photo',
        });

        removeButton.addEventListener('click', async () => {
            removeButton.disabled = true;
            try {
                await api('DELETE', `/api/annonces/${annonceId}/photos/${photo.id}`);
                const updatedAnnonce = await api('GET', `/api/annonces/${annonceId}`);
                displayPhotos(updatedAnnonce.photos ?? []);
            } catch (error) {
                showMessage(messageBox, error.message);
                removeButton.disabled = false;
            }
        });

        photoList.append(el('div', { className: 'photo-item' }, image, removeButton));
    }

    photoInput.disabled = photos.length >= MAX_PHOTOS;
    photoInput.dataset.existingCount = String(photos.length);
}

function fillForm(annonce) {
    form.elements.objet.value = annonce.nom ?? '';
    form.elements.description.value = annonce.description ?? '';

    for (const field of FIELDS.slice(2)) {
        const value = annonce[field] ?? '';
        form.elements[field].value = value;
    }

    premiumActivated = Number(annonce.est_premium) === 1;
    const typeInput = form.querySelector(`[name="type_annonce"][value="${premiumActivated ? 'premium' : 'normal'}"]`);
    typeInput.checked = true;
    typeInputs.forEach((input) => {
        input.disabled = true;
    });
    premiumDurationField.hidden = true;
    typeNote.textContent = premiumActivated
        ? `Cette annonce est Premium jusqu’au ${annonce.premium_fin}.`
        : 'Le type de diffusion est conservé pendant la modification.';

    document.getElementById('form-title').textContent = 'Modifier l’annonce';
    displayPhotos(annonce.photos ?? []);
}

function collectFormData() {
    return Object.fromEntries(FIELDS.map(field => [field, form.elements[field].value]));
}

async function saveAnnonce() {
    if (annonceId) {
        await api('PATCH', `/api/annonces/${annonceId}`, collectFormData());
        return;
    }

    const result = await api('POST', '/api/annonces', collectFormData());
    annonceId = result.id;
    history.replaceState(null, '', `${appBase}/annonce/formulaire?id=${annonceId}`);
}

async function uploadPhotos() {
    const files = Array.from(photoInput.files);
    if (files.length === 0) {
        return;
    }

    const existingCount = Number(photoInput.dataset.existingCount ?? 0);
    if (existingCount + files.length > MAX_PHOTOS) {
        throw new Error(`Vous pouvez ajouter ${MAX_PHOTOS - existingCount} photo(s) maximum.`);
    }

    const body = new FormData();
    for (const file of files) {
        body.append('photos[]', file);
    }

    await api('POST', `/api/annonces/${annonceId}/photos`, body);
    photoInput.value = '';
}

async function activatePremiumForNewAnnonce() {
    if (!annonceId || selectedAnnonceType() !== 'premium' || premiumActivated) {
        return;
    }

    await api('POST', `/api/premium/${annonceId}`, {
        duree: Number(form.elements.duree_premium.value),
    });
    premiumActivated = true;
}

form.addEventListener('submit', async event => {
    event.preventDefault();
    const submitButton = form.querySelector('button[type="submit"]');

    submitButton.disabled = true;
    messageBox.hidden = true;

    try {
        const existingCount = Number(photoInput.dataset.existingCount ?? 0);
        if (existingCount + photoInput.files.length > MAX_PHOTOS) {
            throw new Error(`Vous pouvez avoir ${MAX_PHOTOS} photos maximum par annonce.`);
        }

        await saveAnnonce();
        await uploadPhotos();
        await activatePremiumForNewAnnonce();
        location.assign(`${appBase}/mes-annonces`);
    } catch (error) {
        showMessage(messageBox, error.message);
        submitButton.disabled = false;
    }
});

loadChoices(
    form.elements.categorie_id,
    form.elements.ville,
    { category: 'Choisir une catégorie', city: 'Choisir une ville' }
)
    .then(async () => {
        if (annonceId) {
            const annonce = await api('GET', `/api/annonces/${annonceId}`);
            fillForm(annonce);
        }
    })
    .catch(error => showMessage(messageBox, error.message));
