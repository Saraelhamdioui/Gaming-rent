'use strict';

// Fond animé « Fluid Field » de toute la page d'accueil : un shader WebGL (bruit simplex) rendu avec Three.js
// sur UN SEUL canvas fixe (.fluid-canvas) placé derrière tout le contenu. Adapté du composant FluidFieldBackground
// (même shader, même mouvement), recoloré dans les tons violet / bleu nuit de GamingRent.
//
// - Three.js (r128, version figée) est chargé depuis cdnjs après le chargement de la page, sans bloquer le rendu ni le splash.
// - Fond de secours CSS (classe html.fluid-static) si : WebGL indisponible, Three.js injoignable, contexte WebGL perdu,
//   économie de données, ou « réduire les animations ».
// - Pixel ratio plafonné, animation en pause quand l'onglet est caché, redimensionnement géré.
(() => {
    const root = document.documentElement;
    const canvas = document.querySelector('.fluid-canvas');
    if (!canvas) return;

    const THREE_URL = 'https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js';
    const THREE_TIMEOUT_MS = 12000;

    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const phoneScreen = matchMedia('(max-width: 640px)');

    const VERTEX = `
        void main() {
            gl_Position = vec4(position, 1.0);
        }
    `;

    // Shader d'origine (simplex noise 2D + faisceau animé), couleurs recalées sur la marque :
    // noir profond, violet sombre, violet vif (#7441e1) et touche de bleu nuit. Luminosité volontairement contenue.
    const FRAGMENT = `
        uniform float u_time;
        uniform vec2 u_resolution;

        // Compact 2D Simplex Noise
        vec3 mod289(vec3 x) { return x - floor(x * (1.0 / 289.0)) * 289.0; }
        vec2 mod289(vec2 x) { return x - floor(x * (1.0 / 289.0)) * 289.0; }
        vec3 permute(vec3 x) { return mod289(((x*34.0)+1.0)*x); }

        float snoise(vec2 v) {
            const vec4 C = vec4(0.211324865405187, 0.366025403784439, -0.577350269189626, 0.024390243902439);
            vec2 i  = floor(v + dot(v, C.yy));
            vec2 x0 = v -   i + dot(i, C.xx);
            vec2 i1 = (x0.x > x0.y) ? vec2(1.0, 0.0) : vec2(0.0, 1.0);
            vec4 x12 = x0.xyxy + C.xxzz;
            x12.xy -= i1;
            i = mod289(i);
            vec3 p = permute(permute(i.y + vec3(0.0, i1.y, 1.0)) + i.x + vec3(0.0, i1.x, 1.0));
            vec3 m = max(0.5 - vec3(dot(x0,x0), dot(x12.xy,x12.xy), dot(x12.zw,x12.zw)), 0.0);
            m = m*m;
            m = m*m;
            vec3 x = 2.0 * fract(p * C.www) - 1.0;
            vec3 h = abs(x) - 0.5;
            vec3 ox = floor(x + 0.5);
            vec3 a0 = x - ox;
            m *= 1.79284291400159 - 0.85373472095314 * (a0*a0 + h*h);
            vec3 g;
            g.x  = a0.x  * x0.x  + h.x  * x0.y;
            g.yz = a0.yz * x12.xz + h.yz * x12.yw;
            return 130.0 * dot(m, g);
        }

        void main() {
            vec2 uv = gl_FragCoord.xy / u_resolution.xy;
            uv.x *= u_resolution.x / u_resolution.y;

            // Noir profond légèrement teinté de violet.
            vec3 baseColor = vec3(0.016, 0.008, 0.034);

            // Déformation fluide : le champ de bruit se plie lentement sur lui-même.
            vec2 st = uv * 0.7;
            st += vec2(snoise(st + u_time * 0.05), snoise(st - u_time * 0.05)) * 0.3;

            // Faisceau principal qui dérive en diagonale.
            float beam = smoothstep(0.1, 0.8, snoise(vec2(st.x + st.y * 1.5 - u_time * 0.15, u_time * 0.02)));

            // Couleur du faisceau : bleu nuit -> violet GamingRent, nuancé de violet sombre.
            vec3 blue   = vec3(0.12, 0.20, 0.78);
            vec3 violet = vec3(0.47, 0.25, 0.88);
            vec3 plum   = vec3(0.24, 0.09, 0.48);
            float n = snoise(uv * 1.5 + u_time * 0.1) * 0.5 + 0.5;
            vec3 glow = mix(blue, violet, n);
            glow = mix(glow, plum, 0.35 * (1.0 - n));

            // Voile diffus de violet sombre, très doux, pour la profondeur.
            float wash = smoothstep(-0.2, 0.9, snoise(st * 0.8 + vec2(0.0, u_time * 0.03)));

            vec3 color = baseColor + plum * wash * 0.14 + glow * beam * 0.58;

            // Micro-dither : évite le banding sur les dégradés sombres.
            float dither = fract(sin(dot(gl_FragCoord.xy, vec2(12.9898, 78.233))) * 43758.5453);
            color += (dither - 0.5) / 255.0;

            gl_FragColor = vec4(color, 1.0);
        }
    `;

    let renderer = null;
    let uniforms = null;
    let scene = null;
    let camera = null;
    let raf = 0;
    let running = false;
    let lastNow = 0;
    let elapsed = 20; // départ décalé : une jolie composition dès la première image
    let lastSize = { w: 0, h: 0 };
    let threePromise = null;
    let failed = false;

    const useFallback = () => {
        root.classList.add('fluid-static');
        root.classList.remove('fluid-ready');
    };

    const poorConnection = () => {
        const c = navigator.connection;
        return Boolean(c && c.saveData);
    };

    const shouldSkip = () => reducedMotion.matches || poorConnection();

    const loadThree = () => {
        if (window.THREE) return Promise.resolve();
        if (threePromise) return threePromise;
        threePromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            const timer = setTimeout(() => reject(new Error('Three.js timeout')), THREE_TIMEOUT_MS);
            script.src = THREE_URL;
            script.async = true;
            script.onload = () => { clearTimeout(timer); window.THREE ? resolve() : reject(new Error('Three.js absent')); };
            script.onerror = () => { clearTimeout(timer); reject(new Error('Three.js injoignable')); };
            document.head.appendChild(script);
        });
        return threePromise;
    };

    // Échelle de rendu volontairement basse : le fluide est très doux, le navigateur l'étire sans différence visible,
    // et le coût GPU chute (1x au lieu de 2x ou 3x sur écrans Retina ; 0,75x sur téléphone).
    const pixelRatio = () => (phoneScreen.matches ? 0.75 : Math.min(window.devicePixelRatio || 1, 1));

    const resize = (force) => {
        if (!renderer) return;
        const w = innerWidth;
        const h = innerHeight;
        // Sur mobile, la barre d'adresse qui se masque change la hauteur : on ignore ces petits écarts.
        if (!force && w === lastSize.w && Math.abs(h - lastSize.h) < 150) return;
        lastSize = { w, h };
        renderer.setPixelRatio(pixelRatio());
        renderer.setSize(w, h, false); // la taille CSS est gérée par la feuille de style (fixed, 100 %)
        const buffer = new THREE.Vector2();
        renderer.getDrawingBufferSize(buffer);
        uniforms.u_resolution.value.copy(buffer); // gl_FragCoord est en pixels du buffer, pas en pixels CSS
        if (!running) draw();
    };

    const draw = () => {
        uniforms.u_time.value = elapsed;
        renderer.render(scene, camera);
    };

    const frame = (now) => {
        raf = requestAnimationFrame(frame);
        // 30 images/s sur téléphone (économie de batterie), cadence écran ailleurs.
        if (phoneScreen.matches && now - lastNow < 33) return;
        const dt = Math.min((now - lastNow) / 1000, 0.1); // évite les sauts après une pause
        lastNow = now;
        elapsed += dt;
        draw();
        if (!root.classList.contains('fluid-ready')) root.classList.add('fluid-ready');
    };

    const play = () => {
        if (running || !renderer || failed || document.hidden || shouldSkip()) return;
        running = true;
        lastNow = performance.now();
        raf = requestAnimationFrame(frame);
    };

    const pause = () => {
        running = false;
        cancelAnimationFrame(raf);
    };

    const init = () => {
        try {
            renderer = new THREE.WebGLRenderer({ canvas, alpha: false, antialias: false, powerPreference: 'low-power' });
            if (!renderer.getContext()) throw new Error('WebGL indisponible');
        } catch (error) {
            failed = true;
            useFallback();
            return;
        }

        camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);
        scene = new THREE.Scene();
        uniforms = {
            u_time: { value: elapsed },
            u_resolution: { value: new THREE.Vector2(1, 1) }
        };
        scene.add(new THREE.Mesh(
            new THREE.PlaneGeometry(2, 2),
            new THREE.ShaderMaterial({ vertexShader: VERTEX, fragmentShader: FRAGMENT, uniforms })
        ));

        // Une erreur de compilation du shader ne doit jamais laisser un écran vide : on bascule sur le fond CSS.
        renderer.debug.onShaderError = () => { failed = true; pause(); useFallback(); };

        canvas.addEventListener('webglcontextlost', (event) => {
            event.preventDefault();
            pause();
            root.classList.remove('fluid-ready');
            root.classList.add('fluid-static');
        });
        canvas.addEventListener('webglcontextrestored', () => {
            if (failed) return;
            root.classList.remove('fluid-static');
            resize(true);
            play();
        });

        let pending = 0;
        addEventListener('resize', () => {
            cancelAnimationFrame(pending);
            pending = requestAnimationFrame(() => resize(false));
        }, { passive: true });

        resize(true);
        draw(); // première image immédiate : plus de canvas vide
        root.classList.add('fluid-ready');
        play();
    };

    // Pause quand l'onglet est caché, reprise au retour.
    document.addEventListener('visibilitychange', () => (document.hidden ? pause() : play()));

    // « Réduire les animations » activé/désactivé en cours de visite.
    reducedMotion.addEventListener('change', () => {
        if (reducedMotion.matches) {
            pause();
            useFallback();
        } else if (renderer && !failed) {
            root.classList.remove('fluid-static');
            root.classList.add('fluid-ready');
            play();
        } else if (!renderer && !failed) {
            start();
        }
    });

    function start() {
        if (shouldSkip()) { useFallback(); return; }
        loadThree().then(() => { if (!renderer && !failed) init(); }).catch(() => { failed = true; useFallback(); });
    }

    const kickoff = () => ('requestIdleCallback' in window ? requestIdleCallback(start, { timeout: 1500 }) : setTimeout(start, 0));
    document.readyState === 'complete' ? kickoff() : addEventListener('load', kickoff, { once: true });
})();
