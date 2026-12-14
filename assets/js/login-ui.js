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
})();
