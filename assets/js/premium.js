const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
const message = document.getElementById('premium-message');
const appBase = document.querySelector('meta[name="app-base"]')?.content ?? '';

document.querySelectorAll('.premium-form').forEach((form) => {
    const nativeSelect = form.elements.duree;
    const picker = form.querySelector('.premium-duration-picker');
    const value = picker?.querySelector('.premium-duration-value');
    const labels = {
        '7': '7 jours — réduction client de 10 %',
        '15': '15 jours — réduction client de 15 %',
        '30': '30 jours — réduction client de 20 %',
    };
    const options = picker?.querySelector('.premium-duration-options');
    const summary = picker?.querySelector('summary');

    const placeOptions = () => {
        if (!picker?.open || !options || !summary) return;
        const rect = summary.getBoundingClientRect();
        options.style.left = `${rect.left}px`;
        options.style.top = `${rect.bottom + 6}px`;
        options.style.width = `${rect.width}px`;
    };

    picker?.addEventListener('toggle', () => {
        if (!options) return;
        if (picker.open) {
            document.body.append(options);
            placeOptions();
        } else if (!picker.contains(options)) {
            picker.append(options);
        }
    });
    window.addEventListener('resize', placeOptions);
    window.addEventListener('scroll', placeOptions, true);

    picker?.querySelectorAll('[data-duration]').forEach((option) => {
        option.addEventListener('click', () => {
            const duration = option.dataset.duration;
            nativeSelect.value = duration;
            if (value) value.textContent = labels[duration];
            picker.querySelectorAll('[data-duration]').forEach((item) => {
                const selected = item === option;
                item.classList.toggle('is-selected', selected);
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
            picker.open = false;
        });
    });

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
