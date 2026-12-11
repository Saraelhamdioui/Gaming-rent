'use strict';

(function () {
const appBase = document.querySelector('meta[name="app-base"]')?.content ?? '';
const espaceCsrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const alertToggle = document.getElementById('space-alert-toggle');
const alertState = document.getElementById('space-alert-state');
const alertMessage = document.getElementById('space-alert-message');
const logoutButton = document.getElementById('space-logout');
const sidebarNav = document.querySelector('.space-sidebar nav');
const clientSections = [...document.querySelectorAll('[data-client-section]')];

if (document.body.classList.contains('space-client-body') && clientSections.length > 0) {
    const selectClientSection = (sectionId, updateLocation = false) => {
        const section = clientSections.find((item) => item.id === sectionId) || clientSections[0];
        clientSections.forEach((item) => {
            item.hidden = item !== section;
        });
        sidebarNav?.querySelectorAll('a').forEach((link) => {
            const linkSection = link.dataset.clientTab || link.getAttribute('href')?.slice(1);
            link.classList.toggle('is-current', linkSection === section.id);
        });
        const content = document.querySelector('.space-content');
        if (content) {
            content.scrollTop = 0;
        }
        if (updateLocation && window.location.hash !== `#${section.id}`) {
            history.pushState(null, '', `#${section.id}`);
        }
    };

    sidebarNav?.querySelectorAll('a[href^="#"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            selectClientSection(link.getAttribute('href').slice(1), true);
        });
    });
    window.addEventListener('hashchange', () => {
        selectClientSection(decodeURIComponent(window.location.hash.slice(1)));
    });

    const requestedSection = decodeURIComponent(window.location.hash.slice(1)) || 'profil';
    selectClientSection(requestedSection);
    if (!window.location.hash) {
        history.replaceState(null, '', `${window.location.pathname}${window.location.search}#profil`);
    }
} else if (document.body.classList.contains('space-partner-body')) {
    const partnerSections = [...document.querySelectorAll('[data-partner-section]')];
    const partnerDashboardSections = [...document.querySelectorAll('[data-partner-dashboard-section]')];
    const dashboardPath = `${appBase}/espace` || '/espace';

    const selectPartnerSection = (sectionId, updateLocation = false) => {
        const section = partnerSections.find((item) => item.id === sectionId);
        partnerSections.forEach((item) => {
            item.hidden = item !== section;
        });
        partnerDashboardSections.forEach((item) => {
            item.hidden = Boolean(section);
        });
        sidebarNav?.querySelectorAll('a').forEach((link) => {
            const href = link.getAttribute('href');
            link.classList.toggle(
                'is-current',
                section ? href === `#${section.id}` : href === dashboardPath
            );
        });
        const content = document.querySelector('.space-content');
        if (content) {
            content.scrollTop = 0;
        }
        if (updateLocation && window.location.hash !== `#${sectionId}`) {
            history.pushState(null, '', `#${sectionId}`);
        }
    };

    sidebarNav?.querySelectorAll('a[href^="#"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            selectPartnerSection(link.getAttribute('href').slice(1), true);
        });
    });
    window.addEventListener('hashchange', () => {
        selectPartnerSection(window.location.hash.slice(1));
    });
    selectPartnerSection(window.location.hash.slice(1));
} else {
    sidebarNav?.querySelectorAll('a[href^="#"]').forEach((link) => {
        link.addEventListener('click', () => {
            sidebarNav.querySelectorAll('a').forEach((item) => item.classList.remove('is-current'));
            link.classList.add('is-current');
        });
    });
}

document.querySelectorAll('[data-space-dialog-open]').forEach((button) => {
    button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.spaceDialogOpen);
        if (dialog && typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    });
});

logoutButton?.addEventListener('click', async () => {
    logoutButton.disabled = true;
    try {
        const response = await fetch(`${appBase}/api/auth/logout`, {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-Token': espaceCsrfToken
            },
            body: JSON.stringify({})
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Impossible de vous déconnecter.');
        }
        location.replace(`${appBase}/connexion`);
    } catch (error) {
        logoutButton.disabled = false;
        const message = error instanceof Error ? error.message : 'Une erreur est survenue.';
        window.alert(message);
    }
});

alertToggle?.addEventListener('change', async () => {
    alertToggle.disabled = true;
    alertMessage.hidden = true;
    try {
        const response = await fetch(`${appBase}/api/espace/alertes`, {
            method: alertToggle.checked ? 'POST' : 'DELETE',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                Accept: 'application/json',
                'X-CSRF-Token': espaceCsrfToken
            }
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Impossible d’enregistrer votre préférence.');
        }
        alertState.textContent = result.data.active ? 'ON' : 'OFF';
    } catch (error) {
        alertToggle.checked = !alertToggle.checked;
        alertMessage.textContent = error instanceof Error ? error.message : 'Une erreur est survenue.';
        alertMessage.hidden = false;
    } finally {
        alertToggle.disabled = false;
    }
});
})();
