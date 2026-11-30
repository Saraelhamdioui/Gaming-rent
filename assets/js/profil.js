'use strict';

const form = document.getElementById('profile-form');
const message = document.getElementById('form-message');
const fields = ['nom', 'prenom', 'surnom', 'telephone', 'ville', 'adresse'];
let csrfToken = '';

function showMessage(text, type = 'error') {
    message.textContent = text;
    message.className = `message-${type}`;
    message.hidden = false;
}

function fillProfile(user) {
    for (const field of fields) {
        form.elements.namedItem(field).value = user[field] ?? '';
    }
    document.getElementById('email').value = user.email;
    document.getElementById('profile-role').textContent = `Compte ${user.role} — ${user.surnom}`;
}

async function requestProfile(method, data) {
    const headers = { Accept: 'application/json' };
    if (method === 'PATCH') {
        headers['Content-Type'] = 'application/json';
        headers['X-CSRF-Token'] = csrfToken;
    }
    const response = await fetch('/api/profile', {
        method, headers, credentials: 'same-origin', cache: 'no-store',
        body: data === undefined ? undefined : JSON.stringify(data)
    });
    if (response.status === 401) {
        location.replace('/connexion');
        throw new Error('Session expirée.');
    }
    const result = await response.json();
    if (!response.ok || !result.success) {
        throw new Error([result.message || 'Requête refusée.', ...Object.values(result.details || {})].join('\n'));
    }
    return result.data;
}

requestProfile('GET').then(data => {
    csrfToken = data.csrf_token;
    fillProfile(data.user);
    form.hidden = false;
}).catch(error => showMessage(error.message));

form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    message.hidden = true;
    try {
        const user = await requestProfile('PATCH', Object.fromEntries(new FormData(form)));
        fillProfile(user);
        showMessage('Profil modifié avec succès.', 'success');
    } catch (error) {
        showMessage(error.message);
    } finally {
        button.disabled = false;
    }
});
