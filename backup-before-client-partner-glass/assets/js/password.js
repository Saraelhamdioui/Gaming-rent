'use strict';

(() => {
    const forgot = document.getElementById('forgot-password-form');
    const reset = document.getElementById('reset-password-form');
    const change = document.getElementById('change-password-form');
    const message = document.getElementById('password-message');
    const recoveryEmailForm = document.getElementById('recovery-email-form');
    const recoveryEmailStatus = document.getElementById('recovery-email-status');
    const recoveryEmailMessage = document.getElementById('recovery-email-message');
    const appBase = document.querySelector('meta[name="app-base"]')?.content ?? '';
    if (!message) return;
    const appUrl = path => path.startsWith(appBase + '/') ? path : `${appBase}${path}`;

    function show(text, success = false) {
        message.textContent = text;
        message.className = `security-info message-${success ? 'success' : 'error'}`;
        message.hidden = false;
    }

    async function json(url, method = 'GET', body, csrf) {
        const headers = { Accept: 'application/json' };
        if (body !== undefined) headers['Content-Type'] = 'application/json';
        if (csrf) headers['X-CSRF-Token'] = csrf;
        const response = await fetch(appUrl(url), { method, headers, credentials: 'same-origin', cache: 'no-store', body: body === undefined ? undefined : JSON.stringify(body) });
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
    const recoveryVerificationToken = new URLSearchParams(location.hash.slice(1)).get('verify-recovery-email');
    if (recoveryEmailForm && recoveryEmailStatus && recoveryEmailMessage) {
        const recoveryEmailInput = recoveryEmailForm.elements.namedItem('email');
        const loadRecoveryEmail = async () => {
            try {
                const profile = await json('/api/profile');
                const user = profile.data.user;
                recoveryEmailInput.value = user.email_recuperation_pending || user.email_recuperation || '';
                recoveryEmailStatus.textContent = user.email_recuperation_pending
                    ? 'Nouvelle adresse en attente de vérification.'
                    : user.email_recuperation_verified_at
                    ? 'Adresse de récupération vérifiée.'
                    : 'Aucune adresse de récupération vérifiée.';
            } catch (error) {
                recoveryEmailStatus.textContent = error.message;
            }
        };
        loadRecoveryEmail();
        recoveryEmailForm.addEventListener('submit', async event => {
            event.preventDefault();
            const button = recoveryEmailForm.querySelector('button[type="submit"]');
            button.disabled = true;
            recoveryEmailMessage.hidden = true;
            try {
                const profile = await json('/api/profile');
                const result = await json(
                    '/api/profile/recovery-email',
                    'POST',
                    { email: recoveryEmailInput.value.trim() },
                    profile.data.csrf_token
                );
                recoveryEmailStatus.textContent = 'Vérifiez votre boîte e-mail pour confirmer cette adresse.';
                recoveryEmailMessage.textContent = result.message;
                recoveryEmailMessage.className = 'space-profile-message message-success';
                recoveryEmailMessage.hidden = false;
            } catch (error) {
                recoveryEmailMessage.textContent = error.message;
                recoveryEmailMessage.className = 'space-profile-message message-error';
                recoveryEmailMessage.hidden = false;
            } finally {
                button.disabled = false;
            }
        });
    }

    if (recoveryVerificationToken) {
        history.replaceState(null, '', location.pathname + location.search);
        if (forgot) forgot.hidden = true;
        if (reset) reset.hidden = true;
        json('/api/profile/verify-recovery-email', 'POST', { token: recoveryVerificationToken })
            .then(result => show(result.message, true))
            .catch(error => show(error.message));
    } else if (forgot && reset) {
        if (token) {
            history.replaceState(null, '', location.pathname);
            reset.hidden = false;
            document.getElementById('password-title').textContent = 'Nouveau mot de passe';
            document.getElementById('password-subtitle').textContent = 'Choisissez un nouveau mot de passe.';
        } else forgot.hidden = false;
    }
    bind(forgot, async data => {
        const result = await json(forgot.getAttribute('action'), 'POST', data);
        forgot.reset();
        show(result.message, true);
    });
    bind(reset, async data => {
        const result = await json(reset.getAttribute('action'), 'POST', { ...data, token });
        reset.reset();
        reset.hidden = true;
        show(result.message, true);
    });
    bind(change, async data => {
        const profile = await json('/api/profile');
        const result = await json(change.getAttribute('action'), 'POST', data, profile.data.csrf_token);
        change.reset();
        change.hidden = true;
        show(result.message, true);
        // La session a été fermée côté serveur.
        location.replace(`${appBase}/connexion`);
    });
})();
