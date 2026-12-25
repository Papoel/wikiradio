import './styles/app.css';

document.addEventListener('change', () => {
    document.querySelectorAll('[data-selection]').forEach((counter) => {
        const count = document.querySelectorAll(`input[name="${counter.dataset.selection}"]:checked`).length;
        counter.textContent = `${count} ligne(s) cochée(s)`;
    });
});
