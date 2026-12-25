// Reflet qui suit le pointeur sur les surfaces de verre.
document.addEventListener('pointermove', (event) => {
    const glass = event.target.closest('.space-section, .space-sidebar, .p3-panel, .panel, .form-card, .annonce-card');
    if (!glass) return;
    const box = glass.getBoundingClientRect();
    glass.style.setProperty('--x', `${event.clientX - box.left}px`);
    glass.style.setProperty('--y', `${event.clientY - box.top}px`);
});

/* ==========================================================================
   Dropdowns GamingRent — design 21st.dev (Dropdown) en Liquid Glass violet.
   Chaque <select> du site est habillé automatiquement (y compris ceux créés plus tard par JavaScript).
   Le <select> d'origine reste dans le DOM (caché) : nom, valeur, options, validation, soumission du formulaire
   et évènements input/change fonctionnent exactement comme avant.
   Clavier identique au composant de référence : ↑ ↓ Home End Entrée Espace Échap Tab + saisie rapide (typeahead).
   Le menu est affiché dans <body> (position fixe) : jamais coupé par un overflow ni caché derrière un autre bloc.
   Pour garder un select natif : lui ajouter l'attribut data-native-select.
   ========================================================================== */
(() => {
    'use strict';
    if (!window.HTMLSelectElement || window.__grDropdowns) return;
    window.__grDropdowns = true;

    const CHEVRON = '<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M3 4.75 6 7.75 9 4.75" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    const CHECK = '<svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 7.4 5.8 10.2 11 4.4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    const TYPEAHEAD_DELAY = 600;
    const MAX_LIST = 280;
    const instances = new WeakMap();
    const noMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let openDd = null;
    let seq = 0;

    const make = (tag, className, inner) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (inner) node.innerHTML = inner;
        return node;
    };

    function enhance(select) {
        if (!select.isConnected || select.dataset.grDd || select.multiple || select.size > 1 || select.hasAttribute('data-native-select')) return;
        select.dataset.grDd = '1';

        const style = getComputedStyle(select);
        const parent = select.parentElement;
        const width = select.offsetWidth;
        const height = select.offsetHeight;
        const block = style.display === 'block' || style.display === 'grid' || (width > 0 && parent !== null && width >= parent.clientWidth - 4);
        const id = `gr-dd-${++seq}`;

        const root = make('div', `gr-dd${block ? ' gr-dd--block' : ''}${height > 0 && height < 40 ? ' gr-dd--sm' : ''}`);
        if (!block && width) root.style.minWidth = `${width}px`;
        root.style.marginTop = style.marginTop;
        root.style.marginBottom = style.marginBottom;
        const trigger = make('button', 'gr-dd-trigger', `<span class="gr-dd-value"></span>${CHEVRON}`);
        trigger.type = 'button';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        const valueEl = trigger.firstElementChild;
        root.append(trigger);
        select.after(root);
        select.classList.add('gr-dd-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        const dd = { select, root, trigger, menu: null, list: null, hl: null, items: [], active: -1, viaKey: false, buffer: '', bufferTimer: 0, cleanup: null };
        instances.set(select, dd);

        const accessibleName = () => {
            const own = select.getAttribute('aria-label');
            if (own) return own;
            const label = select.labels && select.labels[0];
            if (!label) return '';
            const copy = label.cloneNode(true);
            copy.querySelectorAll('select, .gr-dd, button').forEach((node) => node.remove());
            return copy.textContent.replace(/\s+/g, ' ').trim();
        };

        dd.refresh = () => {
            const option = select.options[select.selectedIndex];
            const text = option ? option.textContent.trim() : '';
            valueEl.textContent = text;
            trigger.classList.toggle('is-empty', text === '');
            trigger.disabled = select.disabled;
            const name = accessibleName();
            trigger.setAttribute('aria-label', name ? `${name} : ${text}` : text);
        };

        const step = (from, dir) => {
            const n = dd.items.length;
            let i = from;
            for (let k = 0; k < n; k++) {
                i = (i + dir + n) % n;
                if (!dd.items[i].disabled) return i;
            }
            return from;
        };
        const edge = (dir) => step(dir === 1 ? -1 : dd.items.length, dir);

        const moveHighlight = () => {
            const item = dd.items[dd.active];
            if (!item) { dd.hl.style.opacity = '0'; return; }
            dd.hl.style.opacity = '1';
            dd.hl.style.height = `${item.li.offsetHeight}px`;
            dd.hl.style.transform = `translateY(${item.li.offsetTop}px)`;
        };

        const reveal = (index, center) => {
            const li = dd.items[index] && dd.items[index].li;
            if (!li) return;
            const list = dd.list;
            const top = li.offsetTop;
            const bottom = top + li.offsetHeight;
            if (center && list.scrollHeight > list.clientHeight) list.scrollTop = top - (list.clientHeight - li.offsetHeight) / 2;
            else if (top < list.scrollTop) list.scrollTop = top - 4;
            else if (bottom > list.scrollTop + list.clientHeight) list.scrollTop = bottom - list.clientHeight + 4;
        };

        const setActive = (index, viaKey) => {
            dd.active = index;
            dd.items.forEach((item, i) => item.li.classList.toggle('is-active', i === index && !item.disabled));
            if (index >= 0) dd.list.setAttribute('aria-activedescendant', dd.items[index].li.id);
            else dd.list.removeAttribute('aria-activedescendant');
            if (viaKey) reveal(index, false);
            moveHighlight();
        };

        const place = () => {
            const menu = dd.menu;
            if (!menu) return;
            const rect = trigger.getBoundingClientRect();
            const vw = document.documentElement.clientWidth;
            const vh = document.documentElement.clientHeight;
            const gap = 6;
            const margin = 8;
            if (rect.bottom < 0 || rect.top > vh) { dd.close(false); return; }
            menu.style.minWidth = `${Math.min(Math.max(rect.width, 190), vw - margin * 2)}px`;
            dd.list.style.maxHeight = `${MAX_LIST}px`;
            const natural = Math.min(dd.list.scrollHeight, MAX_LIST) + 12;
            const below = vh - rect.bottom - gap - margin;
            const above = rect.top - gap - margin;
            const flip = below < Math.min(natural, 180) && above > below;
            const room = Math.max(96, flip ? above : below);
            dd.list.style.maxHeight = `${Math.min(MAX_LIST, room - 12)}px`;
            const menuWidth = menu.offsetWidth;
            const left = Math.max(margin, Math.min(rect.left, vw - margin - menuWidth));
            const dialog = menu.parentElement?.matches('dialog') ? menu.parentElement : null;
            if (dialog) {
                const dialogRect = dialog.getBoundingClientRect();
                menu.style.position = 'absolute';
                menu.style.left = `${left - dialogRect.left + dialog.scrollLeft}px`;
                if (flip) {
                    menu.style.top = `${rect.top - dialogRect.top + dialog.scrollTop - natural - gap}px`;
                } else {
                    menu.style.top = `${rect.bottom - dialogRect.top + dialog.scrollTop + gap}px`;
                }
                menu.style.bottom = 'auto';
            } else {
                menu.style.position = 'fixed';
                menu.style.left = `${left}px`;
                if (flip) { menu.style.top = 'auto'; menu.style.bottom = `${vh - rect.top + gap}px`; }
                else { menu.style.bottom = 'auto'; menu.style.top = `${rect.bottom + gap}px`; }
            }
            menu.classList.toggle('is-flipped', flip);
            menu.style.transformOrigin = `${Math.max(0, rect.left - left)}px ${flip ? 'bottom' : 'top'}`;
            moveHighlight();
        };

        dd.close = (restoreFocus = true) => {
            const menu = dd.menu;
            if (!menu) return;
            dd.menu = null;
            if (openDd === dd) openDd = null;
            if (dd.cleanup) dd.cleanup();
            dd.cleanup = null;
            clearTimeout(dd.bufferTimer);
            dd.buffer = '';
            dd.active = -1;
            trigger.setAttribute('aria-expanded', 'false');
            trigger.removeAttribute('aria-controls');
            menu.classList.remove('is-open');
            menu.classList.add('is-closing');
            window.setTimeout(() => menu.remove(), noMotion.matches ? 0 : 160);
            if (restoreFocus) trigger.focus({ preventScroll: true });
        };

        const choose = (index) => {
            const item = dd.items[index];
            if (!item || item.disabled) return;
            const changed = !item.opt.selected;
            select.selectedIndex = item.opt.index;
            dd.refresh();
            dd.close(true);
            if (changed) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        };

        const typeahead = (char) => {
            clearTimeout(dd.bufferTimer);
            dd.buffer += char.toLowerCase();
            dd.bufferTimer = window.setTimeout(() => { dd.buffer = ''; }, TYPEAHEAD_DELAY);
            const q = dd.buffer;
            const n = dd.items.length;
            const from = dd.active < 0 ? 0 : dd.active;
            const start = q.length > 1 ? from : from + 1;
            for (let k = 0; k < n; k++) {
                const i = (start + k) % n;
                if (!dd.items[i].disabled && dd.items[i].text.startsWith(q)) { setActive(i, true); return; }
            }
        };

        const onListKey = (event) => {
            const key = event.key;
            if (key === 'ArrowDown' || key === 'ArrowUp') {
                event.preventDefault();
                setActive(step(dd.active, key === 'ArrowDown' ? 1 : -1), true);
            } else if (key === 'Home' || key === 'End') {
                event.preventDefault();
                setActive(edge(key === 'Home' ? 1 : -1), true);
            } else if (key === 'Enter' || key === ' ') {
                event.preventDefault();
                choose(dd.active);
            } else if (key === 'Escape' || key === 'Tab') {
                event.preventDefault();
                dd.close(true);
            } else if (key.length === 1 && !event.metaKey && !event.ctrlKey && !event.altKey) {
                event.preventDefault();
                typeahead(key);
            }
        };

        dd.open = (where) => {
            if (dd.menu || select.disabled) return;
            if (openDd && openDd !== dd) openDd.close(false);

            const menu = make('div', 'gr-dd-menu');
            const list = make('ul', 'gr-dd-list');
            const hl = make('span', 'gr-dd-hl');
            hl.setAttribute('aria-hidden', 'true');
            list.id = `${id}-list`;
            list.setAttribute('role', 'listbox');
            list.tabIndex = -1;
            const name = accessibleName();
            if (name) list.setAttribute('aria-label', name);
            list.append(hl);
            dd.items = [];

            const addOption = (opt) => {
                if (opt.hidden) return;
                const i = dd.items.length;
                const text = opt.textContent.trim();
                const li = make('li', '', `<span class="gr-dd-text"></span><span class="gr-dd-check">${CHECK}</span>`);
                li.firstElementChild.textContent = text;
                li.id = `${id}-o${i}`;
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', String(opt.selected));
                const disabled = opt.disabled || (opt.parentElement.tagName === 'OPTGROUP' && opt.parentElement.disabled);
                if (disabled) { li.setAttribute('aria-disabled', 'true'); li.classList.add('is-disabled'); }
                li.addEventListener('pointermove', () => {
                    if (disabled || dd.active === i) return;
                    setActive(i, false);
                });
                li.addEventListener('click', () => choose(i));
                dd.items.push({ opt, li, disabled, text: text.toLowerCase() });
                list.append(li);
            };
            for (const child of select.children) {
                if (child.tagName === 'OPTGROUP') {
                    const group = make('li', 'gr-dd-group');
                    group.setAttribute('role', 'presentation');
                    group.textContent = child.label;
                    list.append(group);
                    [...child.children].forEach((opt) => { if (opt.tagName === 'OPTION') addOption(opt); });
                } else if (child.tagName === 'OPTION') {
                    addOption(child);
                }
            }
            if (dd.items.length === 0) {
                const empty = make('li', 'gr-dd-empty');
                empty.setAttribute('role', 'presentation');
                empty.textContent = 'Aucun choix disponible';
                list.append(empty);
            }

            menu.append(list);
            (select.closest('dialog') || document.body).append(menu);
            dd.menu = menu;
            dd.list = list;
            dd.hl = hl;
            openDd = dd;
            trigger.setAttribute('aria-expanded', 'true');
            trigger.setAttribute('aria-controls', list.id);
            list.addEventListener('keydown', onListKey);

            const selected = dd.items.findIndex((item) => item.opt.selected);
            const usable = selected >= 0 && !dd.items[selected].disabled;
            const first = where === 'last' ? edge(-1) : (usable ? selected : edge(1));
            place();
            hl.style.transition = 'none';
            dd.active = -1;
            if (dd.items.length) { setActive(first, false); reveal(first, true); moveHighlight(); }
            void hl.offsetWidth;
            hl.style.transition = '';
            void menu.offsetWidth;
            menu.classList.add('is-open');
            list.focus({ preventScroll: true });

            const onDown = (event) => {
                if (!root.contains(event.target) && !menu.contains(event.target)) dd.close(false);
            };
            const onScroll = (event) => { if (!menu.contains(event.target)) place(); };
            const onBlur = () => dd.close(false);
            document.addEventListener('pointerdown', onDown, true);
            window.addEventListener('blur', onBlur);
            window.addEventListener('resize', place);
            window.addEventListener('scroll', onScroll, true);
            dd.cleanup = () => {
                document.removeEventListener('pointerdown', onDown, true);
                window.removeEventListener('blur', onBlur);
                window.removeEventListener('resize', place);
                window.removeEventListener('scroll', onScroll, true);
            };
        };

        trigger.addEventListener('click', () => (dd.menu ? dd.close(true) : dd.open()));
        trigger.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                dd.open();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                dd.open('last');
            }
        });
        // Focus donné au <select> d'origine (label, validation HTML5…) : on le transmet au bouton.
        select.addEventListener('focus', () => trigger.focus());
        select.addEventListener('invalid', () => trigger.classList.add('is-invalid'));
        select.addEventListener('change', () => { trigger.classList.remove('is-invalid'); dd.refresh(); });
        if (select.form) select.form.addEventListener('reset', () => window.setTimeout(dd.refresh, 0));
        dd.refresh();
    }

    // Les scripts du site écrivent parfois select.value / select.selectedIndex sans évènement : on resynchronise l'affichage.
    for (const prop of ['value', 'selectedIndex']) {
        const native = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, prop);
        if (!native || !native.set) continue;
        Object.defineProperty(HTMLSelectElement.prototype, prop, {
            configurable: true,
            enumerable: native.enumerable,
            get: native.get,
            set(value) {
                native.set.call(this, value);
                const dd = instances.get(this);
                if (dd) dd.refresh();
            },
        });
    }

    const scan = (rootNode) => {
        if (rootNode.nodeType !== 1) return;
        if (rootNode.matches('select')) enhance(rootNode);
        rootNode.querySelectorAll('select').forEach(enhance);
    };
    const dispose = (rootNode) => {
        if (rootNode.nodeType !== 1) return;
        const selects = rootNode.matches('select') ? [rootNode] : [...rootNode.querySelectorAll('select')];
        selects.forEach((select) => {
            const dd = instances.get(select);
            if (!dd || select.isConnected) return;
            dd.close(false);
            dd.root.remove();
            instances.delete(select);
            delete select.dataset.grDd;
            select.classList.remove('gr-dd-native');
        });
    };

    const observer = new MutationObserver((records) => {
        const touched = new Set();
        for (const record of records) {
            if (record.type === 'attributes') {
                const owner = record.target.closest && record.target.closest('select');
                if (owner) touched.add(owner);
                continue;
            }
            const owner = record.target.closest && record.target.closest('select');
            if (owner) touched.add(owner);
            record.removedNodes.forEach(dispose);
            record.addedNodes.forEach(scan);
        }
        touched.forEach((select) => { const dd = instances.get(select); if (dd) dd.refresh(); });
    });

    const start = () => {
        scan(document.documentElement);
        observer.observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'selected', 'label'] });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
    window.grEnhanceSelects = () => scan(document.documentElement);
})();
