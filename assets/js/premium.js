const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
const message = document.getElementById('premium-message');
const appBase = document.querySelector('meta[name="app-base"]')?.content ?? '';

document.querySelectorAll('.premium-form').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const response = await fetch(`${appBase}/api/premium/${form.dataset.annonce}`, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ duree: Number(form.elements.duree.value) })
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Activation impossible.');
            }
            message.textContent = result.message;
            const status = form.closest('.p3-reservation-card').querySelector('.premium-status');
            status.textContent = `Premium jusqu’au ${result.data.premium_fin}`;
            status.classList.add('p3-status');
        } catch (error) {
            message.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });
});
