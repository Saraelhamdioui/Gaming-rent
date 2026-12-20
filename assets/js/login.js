'use strict';

const loginForm = document.getElementById('login-form');
const otpForm = document.getElementById('otp-form');
const connected = document.getElementById('connected');
const message = document.getElementById('form-message');
const resend = document.getElementById('resend');
const title = document.getElementById('auth-title');
const subtitle = document.getElementById('auth-subtitle');
const appBase = document.querySelector('meta[name="app-base"]')?.content ?? '';
let timer;

function showMessage(text, type = 'error') {
    message.textContent = text;
    message.className = `message-${type}`;
    message.hidden = false;
}

// L'identité de la préauthentification reste uniquement dans la session PHP.
async function api(path, data) {
    const response = await fetch(`${appBase}/api/auth/${path}`, {
        method: data === undefined ? 'GET' : 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: data === undefined ? undefined : JSON.stringify(data)
    });
    const result = await response.json();
    if (!response.ok || !result.success) {
        throw new Error(result.message || 'Requête refusée.');
    }
    return result.data;
}

function countdown(seconds) {
    clearInterval(timer);
    const end = Date.now() + seconds * 1000;
    const tick = () => {
        const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
        resend.disabled = left > 0;
        resend.textContent = left ? `Renvoyer le code (${left} s)` : 'Renvoyer le code';
        if (!left) clearInterval(timer);
    };
    timer = setInterval(tick, 250);
    tick();
}

function showConnected() {
    clearInterval(timer);
    const next = new URLSearchParams(location.search).get('next') ?? '';
    // Liste fermée de destinations : aucune redirection vers un autre site.
    const target = /^(evaluer|notifications|reclamations|admin)(\?[\w=&-]*)?$/.test(next) ? next : '';
    location.replace(`${appBase}/${target}`);
}

loginForm.addEventListener('submit', async event => {
    event.preventDefault();
    const button = loginForm.querySelector('button[type="submit"]');
    button.disabled = true;
    message.hidden = true;
    try {
        const data = await api('login', Object.fromEntries(new FormData(loginForm)));
        if (data.requires_2fa) {
            loginForm.reset();
            loginForm.hidden = true;
            otpForm.hidden = false;
            title.textContent = 'Vérification en deux étapes';
            subtitle.textContent = 'Saisissez votre code de vérification.';
            showMessage(data.test_mode ? 'Code de vérification généré.' : 'Code envoyé par e-mail.', 'success');
            countdown(data.resend_after || 120);
            document.getElementById('code').focus();
        }
    } catch (error) {
        showMessage(error.message);
    } finally {
        button.disabled = false;
    }
});

otpForm.addEventListener('submit', async event => {
    event.preventDefault();
    const button = otpForm.querySelector('button[type="submit"]');
    button.disabled = true;
    message.hidden = true;
    try {
        const data = await api('verify-2fa', Object.fromEntries(new FormData(otpForm)));
        otpForm.reset();
        showConnected(data.user);
    } catch (error) {
        showMessage(error.message);
    } finally {
        button.disabled = false;
    }
});

resend.addEventListener('click', async () => {
    resend.disabled = true;
    try {
        const data = await api('resend-2fa', {});
        showMessage(data.test_mode ? 'Nouveau code de vérification généré.' : 'Nouveau code envoyé par e-mail.', 'success');
        countdown(data.resend_after || 120);
    } catch (error) {
        showMessage(error.message);
        resend.disabled = false;
    }
});

document.getElementById('logout').addEventListener('click', async () => {
    try {
        await api('logout', {});
        location.replace(`${appBase}/connexion`);
    } catch (error) {
        showMessage(error.message);
    }
});

// Restaurer l'affichage si la session existe déjà.
api('me').then(showConnected).catch(() => {});
