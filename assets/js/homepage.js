'use strict';

const appBase = document.querySelector('meta[name="app-base"]')?.content ?? '';
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const feedback = document.getElementById('home-feedback');

document.addEventListener('click', async event => {
    const button = event.target.closest('.home-favorite-toggle[data-annonce-id]');
    if (!button || button.disabled) {
        return;
    }

    const annonceId = button.dataset.annonceId;
    const isFavorite = button.dataset.favorite === 'true';
    button.disabled = true;

    try {
        const response = await fetch(
            `${appBase}/api/favoris${isFavorite ? `/${annonceId}` : ''}`,
            {
                method: isFavorite ? 'DELETE' : 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: isFavorite ? undefined : JSON.stringify({ annonce_id: annonceId })
            }
        );

        if (response.status === 401) {
            location.assign(`${appBase}/connexion`);
            return;
        }

        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Impossible de modifier vos favoris.');
        }

        location.reload();
    } catch (error) {
        feedback.textContent = error instanceof Error
            ? error.message
            : 'Une erreur est survenue. Veuillez réessayer.';
        feedback.hidden = false;
        button.disabled = false;
    }
});
