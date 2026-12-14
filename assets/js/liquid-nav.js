'use strict';

// Header « Liquid Glass » : spotlight, lentille de survol, indicateur de page active et recherche.
// Interface uniquement : aucune logique d'authentification ni d'API ici.
(() => {
    const header = document.querySelector('.lg-header');
    if (!header) return;

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // ---------- Spotlight : la lumière suit le pointeur sur chaque élément marqué ----------
    header.querySelectorAll('[data-lg-spot]').forEach(el => {
        let frame = 0;
        let x = 0;
        let y = 0;
        const paint = () => {
            frame = 0;
            const box = el.getBoundingClientRect();
            el.style.setProperty('--mx', `${x - box.left}px`);
            el.style.setProperty('--my', `${y - box.top}px`);
        };
        el.addEventListener('pointermove', event => {
            if (event.pointerType === 'touch') return;
            x = event.clientX;
            y = event.clientY;
            el.classList.add('is-spot');
            if (!frame) frame = requestAnimationFrame(paint);
        });
        el.addEventListener('pointerleave', () => el.classList.remove('is-spot'));
    });

    // ---------- Navigation : lentille de survol + indicateur lumineux sous la page active ----------
    const nav = header.querySelector('.lg-nav');
    if (nav) {
        const links = [...nav.querySelectorAll('.lg-link')];
        const lens = nav.querySelector('.lg-lens');
        const indicator = nav.querySelector('.lg-indicator');
        const active = nav.querySelector('.lg-link[aria-current="page"]');
        const storageKey = 'gr-nav-prev';

        const place = (link, xVar, wVar, inset) => {
            const width = Math.max(link.offsetWidth - inset * 2, 14);
            nav.style.setProperty(xVar, `${link.offsetLeft + (link.offsetWidth - width) / 2}px`);
            nav.style.setProperty(wVar, `${width}px`);
        };
        // Déplacement sans transition (positionnement initial ou après redimensionnement).
        const jump = (node, move) => {
            node.style.transition = 'none';
            move();
            void node.offsetWidth;
            node.style.transition = '';
        };
        const showLens = link => {
            if (!nav.classList.contains('is-lens')) {
                jump(lens, () => place(link, '--lx', '--lw', 0));
            } else {
                place(link, '--lx', '--lw', 0);
            }
            nav.classList.add('is-lens');
        };

        links.forEach(link => {
            link.addEventListener('pointerenter', () => showLens(link));
            link.addEventListener('focus', () => showLens(link));
        });
        nav.addEventListener('pointerleave', () => nav.classList.remove('is-lens'));
        nav.addEventListener('focusout', event => {
            if (!nav.contains(event.relatedTarget)) nav.classList.remove('is-lens');
        });

        const syncIndicator = () => {
            if (active) jump(indicator, () => place(active, '--ix', '--iw', 16));
        };

        if (active) {
            let previous = null;
            try { previous = sessionStorage.getItem(storageKey); } catch (error) { /* stockage indisponible */ }
            const from = previous && previous !== active.dataset.navKey
                ? links.find(link => link.dataset.navKey === previous)
                : null;
            if (from && !reduceMotion) {
                // Changement de page : l'indicateur part de l'ancienne page et glisse vers la nouvelle.
                jump(indicator, () => place(from, '--ix', '--iw', 16));
                nav.classList.add('has-active');
                requestAnimationFrame(() => requestAnimationFrame(() => place(active, '--ix', '--iw', 16)));
            } else {
                syncIndicator();
                nav.classList.add('has-active');
            }
            try { sessionStorage.setItem(storageKey, active.dataset.navKey); } catch (error) { /* ignoré */ }
        }

        if (typeof ResizeObserver === 'function') {
            new ResizeObserver(() => {
                syncIndicator();
                nav.classList.remove('is-lens');
            }).observe(nav);
        }
        if (document.fonts?.ready) document.fonts.ready.then(syncIndicator);
    }

    // ---------- Recherche ----------
    const form = header.querySelector('[data-lg-search]');
    const input = form?.elements.q;
    if (!form || !input) return;

    const filters = document.getElementById('filters'); // formulaire du catalogue, s'il est sur la page
    const filterQuery = filters?.elements?.q;
    const syncValue = () => form.classList.toggle('has-value', input.value.trim() !== '');

    // Lien /annonces?q=... (recherche de l'accueil, catégories) : le catalogue ne lisait pas ce paramètre.
    const urlQuery = new URLSearchParams(location.search).get('q');
    if (urlQuery) {
        input.value = urlQuery;
        if (filterQuery) {
            filterQuery.value = urlQuery;
            filters.requestSubmit();
        }
    }
    syncValue();

    input.addEventListener('input', syncValue);
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            if (input.value !== '') {
                input.value = '';
                syncValue();
            } else {
                input.blur();
            }
        }
    });

    form.addEventListener('submit', event => {
        const query = input.value.trim();
        if (filterQuery) {
            // Sur le catalogue : on filtre sur place, sans recharger la page.
            event.preventDefault();
            filterQuery.value = query;
            const url = new URL(location.href);
            if (query) url.searchParams.set('q', query); else url.searchParams.delete('q');
            history.replaceState(null, '', url);
            filters.requestSubmit();
            input.blur();
        } else if (!query) {
            event.preventDefault();
            location.href = form.getAttribute('action');
        }
    });

    // Lien « Recherche » (mobile/tablette) et raccourci clavier « / »
    const focusSearch = () => {
        form.scrollIntoView({ block: 'nearest', behavior: reduceMotion ? 'auto' : 'smooth' });
        input.focus({ preventScroll: true });
    };
    header.querySelectorAll('[data-lg-search-open]').forEach(button => button.addEventListener('click', focusSearch));
    document.addEventListener('keydown', event => {
        const target = event.target;
        const typing = target instanceof HTMLElement && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName));
        if (event.key === '/' && !typing && !event.metaKey && !event.ctrlKey && !event.altKey) {
            event.preventDefault();
            focusSearch();
        }
    });

    // Popover des notifications : se ferme avec Échap ou en cliquant à l'extérieur.
    const popover = header.querySelector('.lg-notifications');
    if (popover) {
        document.addEventListener('pointerdown', event => {
            if (popover.open && !popover.contains(event.target)) popover.open = false;
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && popover.open) {
                popover.open = false;
                popover.querySelector('summary')?.focus();
            }
        });
    }
})();
