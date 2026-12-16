'use strict';

// Splash d'intro de l'accueil : le logo GamingRent est « forgé » lettre par lettre, puis rejoint la navbar.
// Ne s'exécute que si le script inline du <head> a posé html.gr-splash-pending
// (page d'accueil, première visite de la session, sans ancre ni « réduire les animations »).
(() => {
    const root = document.documentElement;
    if (!root.classList.contains('gr-splash-pending')) return;

    const STATE_CLASSES = ['gr-splash-pending', 'gr-splash-hold', 'gr-splash-on', 'gr-splash-lock', 'gr-reveal'];
    const timers = [];
    let splash = null;
    let phase = 'run'; // run -> handoff -> done

    const later = (seconds, run) => timers.push(setTimeout(run, seconds * 1000));
    const abort = () => {
        phase = 'done';
        timers.forEach(clearTimeout);
        splash?.remove();
        root.classList.remove(...STATE_CLASSES);
    };

    try {
        const brand = document.querySelector('.home-header .brand');
        const iconEl = brand?.querySelector('svg');
        const rentEl = brand?.querySelector('span');
        if (!brand || !iconEl || !rentEl || document.hidden || matchMedia('(prefers-reduced-motion: reduce)').matches) {
            abort();
            return;
        }

        // Mesures du vrai logo : le splash en est une copie agrandie, donc l'atterrissage est exact.
        const cs = getComputedStyle(brand);
        const px = value => (Number.isFinite(parseFloat(value)) ? parseFloat(value) : 0);
        const base = {
            font: px(cs.fontSize),
            gap: px(cs.columnGap),
            spacing: px(cs.letterSpacing),
            icon: iconEl.getBoundingClientRect().width,
            rentMargin: px(getComputedStyle(rentEl).marginLeft)
        };
        if (!(base.font > 0) || !(base.icon > 0)) {
            abort();
            return;
        }
        const gamingText = [...brand.childNodes].filter(node => node.nodeType === 3).map(node => node.textContent).join('').trim();
        const rentText = rentEl.textContent.trim();

        // Calendrier (secondes)
        const T = { first: 0.3, every: 0.13, hold: 0.45, flight: 0.85 };
        const STRIKE = 0.42;
        const STAMP = 0.55;
        const strikeAt = i => T.first + i * T.every;
        const impactAt = i => strikeAt(i) + STRIKE * 0.35;

        const esc = text => text.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        // Étincelles identiques à chaque chargement (hash déterministe plutôt que Math.random).
        const rand = n => {
            const x = Math.sin(n * 127.1 + 311.7) * 43758.5453;
            return x - Math.floor(x);
        };
        const SPARKS = innerWidth < 600 ? 3 : 5;
        const sparksHTML = (seed, count, at) => Array.from({ length: count }, (_, i) => {
            const angle = -Math.PI * (0.12 + 0.76 * rand(seed * 31 + i));
            const speed = 0.28 + 0.42 * rand(seed * 17 + i * 3);
            const size = 2 + 1.8 * rand(seed * 5 + i);
            return `<span class="gr-spark" style="--x:${(Math.cos(angle) * speed).toFixed(3)}em;--y:${(Math.sin(angle) * speed).toFixed(3)}em;`
                + `--f:${(0.2 + 0.32 * rand(seed * 7 + i * 11)).toFixed(3)}em;--s:${size.toFixed(1)}px;`
                + `--d:${(0.55 + 0.35 * rand(seed * 13 + i * 5)).toFixed(2)}s;--at:${at.toFixed(3)}s"></span>`;
        }).join('');

        let count = 0;
        const cells = text => [...text].map(char => {
            const i = count++;
            return `<span class="gr-cell"><span class="gr-glyph" style="--t:${strikeAt(i).toFixed(3)}s">${esc(char)}</span>`
                + `<span class="gr-flash" style="--ti:${impactAt(i).toFixed(3)}s"></span>`
                + `<span class="gr-sparks">${sparksHTML(i + 1, SPARKS, impactAt(i))}</span></span>`;
        }).join('');
        const gamingHTML = cells(gamingText);
        const rentHTML = cells(rentText);

        // Le blason est frappé en dernier, comme le point final d'une signature.
        const ICON_AT = strikeAt(count) + 0.04;
        const ICON_IMPACT = ICON_AT + STAMP * 0.45;
        const HANDOFF_AT = ICON_IMPACT + T.hold;

        splash = document.createElement('div');
        splash.className = 'gr-splash';
        splash.setAttribute('aria-hidden', 'true');
        splash.style.setProperty('--heat', `${HANDOFF_AT}s`);
        splash.innerHTML = `<div class="gr-bg"></div><div class="gr-heat"></div>
            <div class="gr-stage">
                <div class="gr-word">
                    <span class="gr-anvil"></span>
                    <span class="gr-icon" style="--t:${ICON_AT.toFixed(3)}s">${iconEl.outerHTML}
                        <span class="gr-flash" style="--ti:${ICON_IMPACT.toFixed(3)}s"></span>
                        <span class="gr-sparks">${sparksHTML(99, SPARKS * 2, ICON_IMPACT)}</span></span>
                    <span class="gr-part">${gamingHTML}</span>
                    <span class="gr-part gr-rent">${rentHTML}</span>
                </div>
                <p class="gr-tag" style="--tag-at:${(ICON_IMPACT - 0.1).toFixed(3)}s">Louez · Jouez · Profitez</p>
            </div>`;

        const stage = splash.querySelector('.gr-stage');
        const word = splash.querySelector('.gr-word');
        word.style.fontFamily = cs.fontFamily;
        word.style.fontWeight = cs.fontWeight;
        word.style.setProperty('--gr-ink', cs.color);
        word.style.setProperty('--gr-violet', getComputedStyle(rentEl).color);

        const applyScale = k => {
            word.style.fontSize = `${base.font * k}px`;
            word.style.gap = `${base.gap * k}px`;
            word.style.letterSpacing = `${base.spacing * k}px`;
            word.style.setProperty('--icon', `${base.icon * k}px`);
            word.style.setProperty('--rm', `${base.rentMargin * k}px`);
        };

        // Le splash remplace le voile CSS dans la même image : aucun clignotement.
        window.scrollTo(0, 0);
        root.classList.add('gr-splash-on', 'gr-splash-lock');
        document.body.append(splash);
        root.classList.remove('gr-splash-pending');

        const k = Math.min(112, Math.max(40, innerWidth * 0.11)) / base.font;
        applyScale(k);
        const width = word.getBoundingClientRect().width;
        if (width > innerWidth * 0.88) applyScale(k * (innerWidth * 0.88) / width);

        const jolt = amount => stage.animate(
            [{ transform: 'translateX(0)' }, { transform: `translateX(${-amount}px)` }, { transform: `translateX(${amount * 0.6}px)` }, { transform: 'translateX(0)' }],
            { duration: 160 }
        );

        const onKey = () => skip();
        const detach = () => window.removeEventListener('keydown', onKey);

        const land = () => {
            if (phase === 'done') return;
            phase = 'done';
            detach();
            splash.classList.add('is-landed');
            root.classList.remove('gr-splash-on');
            later(0.28, () => {
                splash.remove();
                root.classList.remove('gr-splash-lock');
            });
        };

        const handoff = () => {
            if (phase !== 'run') return;
            phase = 'handoff';
            detach();
            root.classList.remove('gr-splash-hold');
            root.classList.add('gr-reveal');
            splash.classList.add('is-handoff');
            const from = word.getBoundingClientRect();
            const to = brand.getBoundingClientRect();
            const flight = word.animate(
                [
                    { transform: 'translate(0px, 0px) scale(1)' },
                    { transform: `translate(${to.left - from.left}px, ${to.top - from.top}px) scale(${to.height / from.height})` }
                ],
                { duration: T.flight * 1000, easing: 'cubic-bezier(.7, 0, .2, 1)', fill: 'forwards' }
            );
            flight.finished.then(land, () => {});
            later(1.6, () => root.classList.remove('gr-reveal'));
        };

        // Un clic ou une touche : le splash se dissout, sans vol, la page est révélée aussitôt.
        function skip() {
            if (phase !== 'run') return;
            phase = 'done';
            detach();
            timers.forEach(clearTimeout);
            splash.classList.add('is-skip');
            root.classList.remove('gr-splash-on', 'gr-splash-hold');
            root.classList.add('gr-reveal');
            later(0.6, () => {
                splash.remove();
                root.classList.remove('gr-splash-lock', 'gr-reveal');
            });
        }

        splash.addEventListener('pointerdown', skip);
        window.addEventListener('keydown', onKey);
        // Retour arrière depuis le cache du navigateur : jamais de splash figé.
        window.addEventListener('pageshow', event => {
            if (event.persisted && phase !== 'done') abort();
        });

        let started = false;
        const start = () => {
            if (started || phase !== 'run') return;
            started = true;
            splash.classList.add('is-forging');
            for (let i = 0; i < count; i++) later(impactAt(i), () => jolt(2));
            later(ICON_IMPACT, () => jolt(3.5));
            later(HANDOFF_AT, handoff);
        };
        // Attendre les polices : les lettres sont frappées dans leur vraie typographie.
        document.fonts?.ready.then(start);
        later(0.7, start);
    } catch (error) {
        console.error('Splash GamingRent :', error);
        abort();
    }
})();
