const search = document.querySelector('.adm-search');
search?.addEventListener('input', () => {
    const fold = (text) => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
    const rows = [...document.querySelectorAll('.page-table tr')].filter((row) => !row.querySelector('th'));
    rows.forEach((row) => {
        const fields = [...row.querySelectorAll('input:not([type=hidden]), textarea')].map((field) => field.value);
        row.hidden = !fold(row.textContent + ' ' + fields.join(' ')).includes(fold(search.value.trim()));
    });
    document.querySelector('.adm-none').hidden = !search.value || rows.some((row) => !row.hidden);
});

// Reflet qui suit le pointeur sur les surfaces de verre.
document.addEventListener('pointermove', (event) => {
    const glass = event.target.closest('.adm-panel, .adm-side');
    if (!glass) return;
    const box = glass.getBoundingClientRect();
    glass.style.setProperty('--x', `${event.clientX - box.left}px`);
    glass.style.setProperty('--y', `${event.clientY - box.top}px`);
});

// Fenêtre de confirmation en verre, à la place de celle du navigateur.
const dialog = document.createElement('dialog');
dialog.className = 'adm-dialog';
dialog.innerHTML = '<form method="dialog"><h2>Confirmer l’action</h2><p></p><div><button class="page-btn" value="no" autofocus>Annuler</button><button class="page-btn is-danger" value="yes">Confirmer</button></div></form>';
document.body.append(dialog);
let pending = null;
let approved = false;
document.addEventListener('submit', (event) => {
    const message = event.submitter?.dataset.confirm;
    if (!message || approved) return;
    event.preventDefault();
    pending = [event.target, event.submitter];
    dialog.querySelector('p').textContent = message;
    dialog.returnValue = '';
    dialog.showModal();
});
dialog.addEventListener('close', () => {
    if (dialog.returnValue !== 'yes') return;
    approved = true;
    pending[0].requestSubmit(pending[1]);
});
