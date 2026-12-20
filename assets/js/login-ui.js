'use strict';

// Interface de la page de connexion uniquement : aucune logique d'authentification ici.
(() => {
    const input = document.getElementById('mot_de_passe');
    const toggle = document.getElementById('pw-toggle');
    if (input && toggle) {
        const eyeOn = toggle.querySelector('.eye-on');
        const eyeOff = toggle.querySelector('.eye-off');
        toggle.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            eyeOn.hidden = show;
            eyeOff.hidden = !show;
            toggle.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        });
    }

    const video = document.querySelector('.video-bg video');
    if (video) {
        // Si la vidéo ne charge pas, l'image d'affiche et le dégradé restent visibles.
        video.querySelector('source')?.addEventListener('error', () => video.remove());
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            video.pause();
        } else {
            video.play().catch(() => {});
        }
    }

    document.addEventListener('click', event => {
        const link = event.target.closest('a');
        if (!link) {
            return;
        }
        const href = (link.getAttribute('href') || '').toLowerCase();
        const label = (link.textContent || '').trim().toLowerCase();
        const isCategoryLink = /(?:^#(?:univers|categorie)|\/(?:annonces|catalogue)(?:[/?]|$)|jeux?%20de%20soci|jeux?%20vid|matériel%20gaming)/i.test(href)
            || ['jeux de société', 'jeux vidéo', 'matériel gaming'].some(category => label.includes(category));
        if (isCategoryLink) {
            event.preventDefault();
        }
    });
})();
