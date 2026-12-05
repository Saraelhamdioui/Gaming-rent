'use strict';

const listBox = document.getElementById('annonces');
const messageBox = document.getElementById('message');

async function archiveAnnonce(annonce) {
    const confirmed = confirm(`Archiver l'annonce « ${annonce.nom} » ?`);
    if (!confirmed) {
        return;
    }

    try {
        await api('POST', `/api/annonces/${annonce.annonce_id}/archive`);
        await loadAnnonces();
        showMessage(messageBox, 'Annonce archivée avec succès.', 'success');
    } catch (error) {
        showMessage(messageBox, error.message);
    }
}

function actionsFor(annonce) {
    if (annonce.statut === 'archivee') {
        return [];
    }

    const editLink = el('a', {
        className: 'button primary small',
        href: `/annonce/formulaire?id=${annonce.annonce_id}`,
        textContent: 'Modifier',
    });

    const archiveButton = el('button', {
        className: 'button outline small',
        type: 'button',
        textContent: 'Archiver',
    });
    archiveButton.addEventListener('click', () => archiveAnnonce(annonce));

    return [editLink, archiveButton];
}

async function loadAnnonces() {
    messageBox.hidden = true;
    const annonces = await api('GET', '/api/annonces');
    listBox.replaceChildren(...annonces.map(annonce => annonceCard(annonce, actionsFor(annonce))));

    if (annonces.length === 0) {
        listBox.append(el('p', {
            className: 'meta',
            textContent: "Vous n'avez pas encore d'annonce.",
        }));
    }
}

loadAnnonces().catch(error => showMessage(messageBox, error.message));
