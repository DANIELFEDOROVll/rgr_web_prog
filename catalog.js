document.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('#catalog-grid .card');
    const counterEl = document.getElementById('visible-counter');
    const toggleBtn = document.getElementById('toggle-desc-btn');
    const descriptions = document.querySelectorAll('#catalog-grid .card-desc');

    if (counterEl) {
        counterEl.textContent = `Показано карточек на странице: ${cards.length}`;
    }

    if (!toggleBtn || descriptions.length === 0) {
        if (toggleBtn) {
            toggleBtn.hidden = true;
        }
        return;
    }

    let hidden = false;
    toggleBtn.textContent = 'Скрыть описания';

    toggleBtn.addEventListener('click', () => {
        hidden = !hidden;
        descriptions.forEach((desc) => {
            desc.hidden = hidden;
        });
        toggleBtn.textContent = hidden ? 'Показать описания' : 'Скрыть описания';
    });
});
