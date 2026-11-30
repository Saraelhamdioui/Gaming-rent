'use strict';

// Récupérer les composants du formulaire.
const registerForm = document.getElementById('register-form');
const formMessage = document.getElementById('form-message');
const submitButton = document.getElementById('submit-button');

// Afficher un message sans interpréter du contenu HTML.
function showMessage(message, type) {
    formMessage.textContent = message;
    formMessage.className = `message-${type}`;
    formMessage.hidden = false;
}

// Effacer les erreurs précédentes.
function clearErrors() {
    formMessage.hidden = true;
    formMessage.textContent = '';

    registerForm.querySelectorAll('[aria-invalid]').forEach(input => {
        input.removeAttribute('aria-invalid');
    });
}

// Afficher ou masquer les mots de passe.
document.querySelectorAll('.toggle-password').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.target);
        const isHidden = input.type === 'password';

        input.type = isHidden ? 'text' : 'password';
        button.textContent = isHidden ? 'Masquer' : 'Afficher';
        button.setAttribute('aria-pressed', String(isHidden));
    });
});

// Gérer l'inscription sans recharger la page.
if (registerForm) {
    registerForm.addEventListener('submit', async event => {
        event.preventDefault();

        clearErrors();

        const formData = new FormData(registerForm);
        const data = Object.fromEntries(formData.entries());

        // Vérifier la confirmation du mot de passe.
        if (data.mot_de_passe !== data.confirmation) {
            document.getElementById('confirmation')
                .setAttribute('aria-invalid', 'true');

            showMessage(
                'Les mots de passe ne correspondent pas.',
                'error'
            );

            return;
        }

        // Respecter la limite du hachage bcrypt.
        if (new TextEncoder().encode(data.mot_de_passe).length > 72) {
            showMessage(
                'Le mot de passe ne doit pas dépasser 72 octets.',
                'error'
            );

            return;
        }

        // La confirmation ne doit pas être envoyée au serveur.
        delete data.confirmation;

        // Empêcher les soumissions multiples.
        submitButton.disabled = true;
        submitButton.textContent = 'Inscription en cours...';

        try {
            const response = await fetch(registerForm.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify(data)
            });

            const result = await response.json();

            // Traiter les erreurs retournées par le backend.
            if (!response.ok || !result.success) {
                const messages = [
                    result.message || 'Inscription impossible.'
                ];

                if (result.details) {
                    for (const [field, message] of Object.entries(result.details)) {
                        messages.push(String(message));

                        const input = registerForm.elements.namedItem(field);

                        if (input instanceof HTMLElement) {
                            input.setAttribute('aria-invalid', 'true');
                        }
                    }
                }

                showMessage(messages.join('\n'), 'error');
                return;
            }

            // Réinitialiser le formulaire après la création du compte.
            registerForm.reset();

            showMessage(
                'Votre compte a été créé avec succès !',
                'success'
            );

        } catch (error) {
            showMessage(
                'Impossible de communiquer avec le serveur. Réessayez.',
                'error'
            );
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = "S'inscrire";
        }
    });
}