'use strict';

(() => {
    const forgot = document.getElementById('forgot-password-form');
    const reset = document.getElementById('reset-password-form');
    const change = document.getElementById('change-password-form');
    const message = document.getElementById('password-message');
    if (!message) return;

    function show(text, success = false) {
        message.textContent = text;
        message.className = `security-info message-${success ? 'success' : 'error'}`;
        message.hidden = false;
    }

    async function json(url, method = 'GET', body, csrf) {
        const headers = { Accept: 'application/json' };
        if (body !== undefined) headers['Content-Type'] = 'application/json';
        if (csrf) headers['X-CSRF-Token'] = csrf;
        const response = await fetch(url, { method, headers, credentials: 'same-origin', cache: 'no-store', body: body === undefined ? undefined : JSON.stringify(body) });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Requête impossible.');
        return data;
    }

    function bind(form, handler) {
        if (!form) return;
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const data = Object.fromEntries(new FormData(form));
            if (data.confirmation !== undefined && (data.mot_de_passe !== data.confirmation || new TextEncoder().encode(data.mot_de_passe).length > 72)) {
                show('Vérifiez la confirmation et la longueur du mot de passe.');
                return;
            }
            button.disabled = true;
            message.hidden = true;
            try { await handler(data); }
            catch (error) { show(error.message); }
            finally { button.disabled = false; }
        });
    }

    // Le fragment du lien n'est pas transmis au serveur ni à ses journaux HTTP.
    const token = new URLSearchParams(location.hash.slice(1)).get('token');
    if (forgot && reset) {
        if (token) {
            history.replaceState(null, '', location.pathname);
            reset.hidden = false;
            document.getElementById('password-title').textContent = 'Nouveau mot de passe';
            document.getElementById('password-subtitle').textContent = 'Choisissez un nouveau mot de passe.';
        } else forgot.hidden = false;
    }
    bind(forgot, async data => {
        const result = await json(forgot.action, 'POST', data);
        forgot.reset();
        show(result.message, true);
    });
    bind(reset, async data => {
        const result = await json(reset.action, 'POST', { ...data, token });
        reset.reset();
        reset.hidden = true;
        show(result.message, true);
    });
    bind(change, async data => {
        const profile = await json('/api/profile');
        const result = await json(change.action, 'POST', data, profile.data.csrf_token);
        change.reset();
        change.hidden = true;
        show(result.message, true);
        // La session a été fermée côté serveur.
        location.replace('/connexion');
    });
})();
