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
const sidebarToggles = [...document.querySelectorAll('.space-sidebar-toggle')];
const sidebar = document.getElementById('space-sidebar');
const paginationStates = new WeakMap();
const paginationInstances = new Set();
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function animateSection(section) {
    if (!section || prefersReducedMotion || typeof section.animate !== 'function') {
        return;
    }

    if (typeof section.getAnimations === 'function') {
        section.getAnimations().forEach((animation) => animation.cancel());
    }
    section.animate(
        [
            { opacity: 0, transform: 'translateY(8px)' },
            { opacity: 1, transform: 'translateY(0)' }
        ],
        { duration: 220, easing: 'ease-out' }
    );
}

function setupSpacePagination(root, selector, options = {}) {
    let state = root && paginationStates.get(root);
    if (!root || !selector) {
        return null;
    }

    if (!state) {
        const nav = document.createElement('nav');
        nav.className = 'space-pagination';
        state = {
            root,
            nav,
            page: 1,
            pageSize: 5,
            fixedPageSize: false,
            pageRanges: [],
            filter: () => true,
            render: null,
        };
        paginationStates.set(root, state);
        paginationInstances.add(state);
    }

    state.selector = selector;
    state.label = options.label || state.label || 'résultats';
    const configuredPageSize = Number(options.pageSize ?? root.dataset.spacePaginationPageSize);
    if (Number.isInteger(configuredPageSize) && configuredPageSize > 0) {
        state.pageSize = configuredPageSize;
        state.fixedPageSize = true;
    }
    if (typeof options.filter === 'function') {
        state.filter = options.filter;
    }
    const renderNavigation = (pageCount, start, end, total) => {
        const nav = state.nav;
        nav.replaceChildren();
        nav.setAttribute('aria-label', `Pagination des ${state.label}`);
        const summary = document.createElement('span');
        summary.className = 'space-pagination-summary';
        summary.setAttribute('role', 'status');
        summary.setAttribute('aria-live', 'polite');
        summary.textContent = `Affichage de ${start} à ${end} sur ${total} résultats`;

        const controls = document.createElement('div');
        controls.className = 'space-pagination-controls';
        const addButton = (text, label, page, disabled = false, current = false) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'space-pagination-button';
            button.textContent = text;
            button.setAttribute('aria-label', label);
            button.disabled = disabled;
            if (current) {
                button.setAttribute('aria-current', 'page');
            }
            button.addEventListener('click', () => {
                state.page = page;
                state.render();
            });
            controls.append(button);
        };

        addButton('‹', 'Page précédente', state.page - 1, state.page === 1);
        const firstPage = Math.max(1, Math.min(state.page - 2, pageCount - 4));
        const lastPage = Math.min(pageCount, firstPage + 4);
        for (let page = firstPage; page <= lastPage; page += 1) {
            addButton(String(page), `Page ${page}`, page, false, page === state.page);
        }
        addButton('›', 'Page suivante', state.page + 1, state.page === pageCount);
        nav.append(summary, controls);
    };

    state.render = () => {
        const allItems = [...root.querySelectorAll(state.selector)];
        const items = allItems.filter(state.filter);
        const nav = state.nav;
        if (items.length === 0) {
            allItems.forEach((item) => {
                item.hidden = true;
            });
            nav.hidden = true;
            nav.remove();
            state.pageRanges = [];
            return;
        }

        const includedItems = new Set(items);
        allItems.forEach((item) => {
            item.hidden = !includedItems.has(item);
        });
        nav.hidden = false;
        if (nav.parentElement !== root) {
            root.append(nav);
        }

        const initialPageCount = state.pageRanges.length || Math.ceil(items.length / state.pageSize);
        state.page = Math.min(Math.max(state.page, 1), Math.max(initialPageCount, 1));
        const currentRange = state.pageRanges[state.page - 1] || { start: 0, end: Math.min(state.pageSize, items.length) };
        renderNavigation(initialPageCount, currentRange.start + 1, currentRange.end, items.length);

        const number = (value) => Number.parseFloat(value) || 0;
        const tableWrap = items[0].closest('.space-table-wrap');
        const navStyle = window.getComputedStyle(nav);
        const rootStyle = window.getComputedStyle(root);
        const navHeight = nav.getBoundingClientRect().height + number(navStyle.marginTop) + number(navStyle.marginBottom);
        const paddingHeight = number(rootStyle.paddingTop) + number(rootStyle.paddingBottom);
        const rootGap = number(rootStyle.rowGap);
        const tableHeader = tableWrap?.querySelector('thead');
        const availableHeight = tableWrap
            ? tableWrap.clientHeight - (tableHeader?.getBoundingClientRect().height || 0)
            : root.clientHeight - navHeight - paddingHeight - rootGap;
        const itemParent = items[0].parentElement;
        const itemParentStyle = itemParent ? window.getComputedStyle(itemParent) : null;
        const itemGap = itemParentStyle ? number(itemParentStyle.rowGap) : 0;
        const ranges = [];

        if (state.fixedPageSize) {
            for (let start = 0; start < items.length; start += state.pageSize) {
                ranges.push({ start, end: Math.min(start + state.pageSize, items.length) });
            }
        } else if (availableHeight > 0) {
            let start = 0;
            let usedHeight = 0;
            items.forEach((item, index) => {
                const itemHeight = Math.max(item.getBoundingClientRect().height, 1);
                const gap = index === start ? 0 : itemGap;
                if (index > start && usedHeight + gap + itemHeight > availableHeight) {
                    ranges.push({ start, end: index });
                    start = index;
                    usedHeight = itemHeight;
                } else {
                    usedHeight += gap + itemHeight;
                }
            });
            ranges.push({ start, end: items.length });
        } else {
            for (let start = 0; start < items.length; start += state.pageSize) {
                ranges.push({ start, end: Math.min(start + state.pageSize, items.length) });
            }
        }

        state.pageRanges = ranges;
        state.page = Math.min(Math.max(state.page, 1), ranges.length);
        const range = ranges[state.page - 1];
        const visibleItems = new Set(items.slice(range.start, range.end));
        allItems.forEach((item) => {
            item.hidden = !visibleItems.has(item);
        });
        renderNavigation(ranges.length, range.start + 1, range.end, items.length);
    };
    state.render();

    return {
        updateFilter(filter) {
            state.filter = filter;
            state.page = 1;
            state.render();
        },
        refresh() {
            state.render();
        },
    };
}

window.setupSpacePagination = setupSpacePagination;
window.refreshSpacePagination = (container) => {
    paginationInstances.forEach((state) => {
        if (!container || container === state.root || container.contains(state.root)) {
            state.render();
        }
    });
};
document.querySelectorAll('[data-space-pagination-items]').forEach((root) => {
    setupSpacePagination(root, root.dataset.spacePaginationItems, {
        label: root.dataset.spacePaginationLabel,
        pageSize: root.dataset.spacePaginationPageSize,
    });
});

let paginationResizeScheduled = false;
window.addEventListener('resize', () => {
    if (paginationResizeScheduled) {
        return;
    }
    paginationResizeScheduled = true;
    window.requestAnimationFrame(() => {
        paginationResizeScheduled = false;
        window.refreshSpacePagination();
    });
});

if (sidebarToggles.length > 0 && sidebar) {
    sidebar.setAttribute('aria-hidden', 'false');
    sidebarToggles.forEach((sidebarToggle) => {
        sidebarToggle.addEventListener('click', () => {
            const collapsed = document.body.classList.toggle('space-sidebar-collapsed');
            sidebarToggles.forEach((toggle) => {
                toggle.setAttribute('aria-expanded', String(!collapsed));
                toggle.setAttribute(
                    'aria-label',
                    collapsed ? 'Afficher le menu latéral' : 'Masquer le menu latéral'
                );
            });
            sidebar.setAttribute('aria-hidden', String(collapsed));
            window.requestAnimationFrame(() => window.refreshSpacePagination());
        });
    });
}

if (document.body.classList.contains('space-client-body') && clientSections.length > 0) {
    const selectClientSection = (sectionId, updateLocation = false) => {
        const section = clientSections.find((item) => item.id === sectionId) || clientSections[0];
        clientSections.forEach((item) => {
            item.hidden = item !== section;
        });
        animateSection(section);
        window.refreshSpacePagination?.(section);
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
        document.body.classList.toggle('space-dashboard-view', !section);
        partnerSections.forEach((item) => {
            item.hidden = item !== section;
        });
        partnerDashboardSections.forEach((item) => {
            item.hidden = Boolean(section);
        });
        animateSection(section || partnerDashboardSections[0]);
        window.refreshSpacePagination?.(document.querySelector('.space-content'));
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
