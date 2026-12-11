'use strict';

const form = document.getElementById('profile-form');
const message = document.getElementById('form-message');
const summary = document.getElementById('profile-summary');
const editButton = document.getElementById('profile-edit');
const cancelButton = document.getElementById('profile-cancel');
const fields = ['nom', 'prenom', 'surnom', 'telephone', 'ville', 'adresse'];
const appBase = document.querySelector('meta[name="app-base"]')?.content ?? '';
let csrfToken = '';
let currentUser = null;

function showMessage(text, type = 'error') {
    message.textContent = text;
    message.className = `message-${type}`;
    message.hidden = false;
}

function fillProfile(user) {
    for (const field of fields) {
        form.elements.namedItem(field).value = user[field] ?? '';
        const summaryField = summary?.querySelector(`[data-profile-value="${field}"]`);
        if (summaryField) {
            summaryField.textContent = user[field] || 'Non renseigné';
        }
    }
    document.getElementById('email').value = user.email;
    const summaryEmail = summary?.querySelector('[data-profile-value="email"]');
    if (summaryEmail) {
        summaryEmail.textContent = user.email;
    }
    document.getElementById('profile-role').textContent = `Compte ${user.role} — ${user.surnom}`;
}

function setEditing(editing) {
    if (summary && editButton) {
        summary.hidden = editing;
        form.hidden = !editing;
        editButton.hidden = editing;
    } else {
        form.hidden = false;
    }
}

async function requestProfile(method, data) {
    const headers = { Accept: 'application/json' };
    if (method === 'PATCH') {
        headers['Content-Type'] = 'application/json';
        headers['X-CSRF-Token'] = csrfToken;
    }
    const response = await fetch(`${appBase}/api/profile`, {
        method, headers, credentials: 'same-origin', cache: 'no-store',
        body: data === undefined ? undefined : JSON.stringify(data)
    });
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

requestProfile('GET').then(data => {
    csrfToken = data.csrf_token;
    currentUser = data.user;
    fillProfile(currentUser);
    if (summary && editButton) {
        summary.hidden = false;
        editButton.hidden = false;
    } else {
        form.hidden = false;
    }
}).catch(error => showMessage(error.message));

editButton?.addEventListener('click', () => {
    message.hidden = true;
    setEditing(true);
});

cancelButton?.addEventListener('click', () => {
    fillProfile(currentUser);
    message.hidden = true;
    setEditing(false);
});

form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    message.hidden = true;
    try {
        const user = await requestProfile('PATCH', Object.fromEntries(new FormData(form)));
        currentUser = user;
        fillProfile(user);
        setEditing(false);
        showMessage('Profil modifié avec succès.', 'success');
    } catch (error) {
        showMessage(error.message);
    } finally {
        button.disabled = false;
    }
});
