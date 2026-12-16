'use strict';

const listBox = document.getElementById('annonces');
const messageBox = document.getElementById('message');

function annonceIsPremium(annonce) {
    return Number(annonce.est_premium) === 1;
}

async function updateAnnonceStatus(annonce, action, successMessage) {
    try {
        await api('POST', `/api/annonces/${annonce.annonce_id}/${action}`);
        await loadAnnonces();
        showMessage(messageBox, successMessage, 'success');
    } catch (error) {
        showMessage(messageBox, error.message);
    }
}

function annonceDetailsDialog(annonce) {
    const dialog = el('dialog', {
        className: 'space-detail-dialog',
        ariaLabel: `Détails de ${annonce.nom}`,
    });
    const heading = el('div', { className: 'space-detail-heading' },
        el('h2', { textContent: annonce.nom }),
    );
    const closeForm = el('form', { method: 'dialog' });
    closeForm.append(el('button', {
        className: 'space-dialog-close',
        type: 'submit',
        textContent: '×',
        ariaLabel: 'Fermer',
    }));
    heading.append(closeForm);

    const photo = annonce.photo
        ? el('img', { src: annonce.photo, alt: annonce.nom })
        : el('div', { className: 'space-image-empty', textContent: 'Pas de photo' });
    const status = annonce.statut === 'active' ? 'En ligne' : 'Archivée';
    const premium = annonceIsPremium(annonce);
    const details = el('div', {},
        el('strong', { textContent: annonce.nom }),
        el('span', { textContent: `Catégorie : ${annonce.categorie}` }),
        el('span', { textContent: `Ville : ${annonce.ville}` }),
        el('span', { textContent: availabilityText(annonce) }),
        el('span', { textContent: `Prix : ${formatPrice(annonce.prix_jour)}` }),
        el('span', { textContent: `Statut : ${status}` }),
        el('span', {
            textContent: premium
                ? (annonce.premium_duree
                    ? `Type : Premium ${annonce.premium_duree} jours, réduction client de ${annonce.remise_pourcentage}% jusqu’au ${annonce.premium_fin}`
                    : `Type : Premium jusqu’au ${annonce.premium_fin}`)
                : 'Type : Normale',
        })
    );
    const product = el('div', { className: 'space-detail-product' }, photo, details);

    const actions = el('div', { className: 'space-detail-actions' });
    actions.append(el('a', {
        className: 'button primary small',
        href: `${appBase}/annonce/formulaire?id=${annonce.annonce_id}`,
        textContent: 'Modifier',
    }));
    if (annonce.statut === 'archivee') {
        const reactivateButton = el('button', {
            className: 'button primary small',
            type: 'button',
            textContent: 'Réactiver',
        });
        reactivateButton.addEventListener('click', async () => {
            reactivateButton.disabled = true;
            await updateAnnonceStatus(annonce, 'reactivate', 'Annonce réactivée et publiée.');
            reactivateButton.disabled = false;
        });
        actions.append(reactivateButton);
    } else {
        const archiveButton = el('button', {
            className: 'button outline small',
            type: 'button',
            textContent: 'Archiver',
        });
        archiveButton.addEventListener('click', async () => {
            if (!confirm(`Archiver l'annonce « ${annonce.nom} » ?`)) {
                return;
            }
            archiveButton.disabled = true;
            await updateAnnonceStatus(annonce, 'archive', 'Annonce archivée avec succès.');
            archiveButton.disabled = false;
        });
        actions.append(archiveButton);
    }

    if (annonce.statut === 'active' && !premium) {
        const premiumForm = el('form', { className: 'premium-form-inline' });
        const durationSelect = el('select', { name: 'duree', required: true },
            el('option', { value: '7', textContent: '7 jours — réduction client de 10 %' }),
            el('option', { value: '15', textContent: '15 jours — réduction client de 15 %' }),
            el('option', { value: '30', textContent: '30 jours — réduction client de 20 %' })
        );
        premiumForm.append(
            el('label', {}, 'Durée Premium', durationSelect),
            el('button', { className: 'button primary', type: 'submit', textContent: 'Activer Premium' })
        );
        premiumForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = premiumForm.querySelector('button[type="submit"]');
            button.disabled = true;
            try {
                await api('POST', `/api/premium/${annonce.annonce_id}`, {
                    duree: Number(durationSelect.value),
                });
                await loadAnnonces();
                showMessage(messageBox, 'Option Premium activée.', 'success');
            } catch (error) {
                showMessage(messageBox, error.message);
                button.disabled = false;
            }
        });
        dialog.append(heading, product, actions, premiumForm);
    } else {
        dialog.append(heading, product, actions);
    }
    return dialog;
}

function annonceRow(annonce) {
    const product = el('div', { className: 'space-announce-product' });
    if (annonce.photo) {
        product.append(el('img', { className: 'space-announce-thumb', src: annonce.photo, alt: '' }));
    } else {
        product.append(el('span', { className: 'space-announce-thumb space-image-empty', textContent: '🎮' }));
    }
    product.append(el('strong', { textContent: annonce.nom }));

    const row = el('tr');
    row.append(
        el('td', {}, product),
        el('td', { textContent: `${annonce.categorie} · ${annonce.ville}` }),
        el('td', { textContent: formatPrice(annonce.prix_jour) }),
        el('td', {}, el('span', {
            className: `space-premium-badge ${annonceIsPremium(annonce) ? '' : 'space-normal-badge'}`,
            textContent: annonceIsPremium(annonce) ? 'Premium' : 'Normale',
        })),
        el('td', {}, el('span', {
            className: `space-status ${annonce.statut === 'active' ? '' : 'status-archivee'}`,
            textContent: annonce.statut === 'active' ? 'En ligne' : 'Archivée',
        })),
    );

    const consulter = el('button', {
        className: 'space-consult-button',
        type: 'button',
        textContent: 'Consulter',
        ariaHasPopup: 'dialog',
    });
    const dialog = annonceDetailsDialog(annonce);
    consulter.addEventListener('click', () => dialog.showModal());
    row.append(el('td', {}, consulter, dialog));
    return row;
}

async function loadAnnonces() {
    messageBox.hidden = true;
    const annonces = await api('GET', '/api/annonces');
    if (annonces.length === 0) {
        listBox.replaceChildren(el('p', {
            className: 'space-empty',
            textContent: "Vous n'avez pas encore d'annonce.",
        }));
        window.setupSpacePagination?.(listBox, 'tbody tr', { label: 'annonces' });
        return;
    }

    const table = el('table', { className: 'space-rentals-table space-annonces-table' });
    const head = el('thead', {}, el('tr', {},
        el('th', { textContent: 'Matériel' }),
        el('th', { textContent: 'Catégorie · Ville' }),
        el('th', { textContent: 'Prix / jour' }),
        el('th', { textContent: 'Type' }),
        el('th', { textContent: 'Statut' }),
        el('th', { textContent: '' })
    ));
    const body = el('tbody', {}, ...annonces.map(annonceRow));
    table.append(head, body);
    listBox.replaceChildren(el('div', { className: 'space-table-wrap' }, table));
    window.setupSpacePagination?.(listBox, 'tbody tr', { label: 'annonces' });
}

loadAnnonces().catch(error => showMessage(messageBox, error.message));
