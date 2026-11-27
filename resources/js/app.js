import './calendar';

document.addEventListener('input', (event) => {
    const colorInput = event.target;

    if (!(colorInput instanceof HTMLInputElement) || !colorInput.matches('[data-category-color-input]')) {
        return;
    }

    const preview = document.querySelector('[data-category-color-preview]');

    if (!(preview instanceof HTMLElement)) {
        return;
    }

    const colorValue = document.querySelector('[data-category-color-value]');

    if (!(colorValue instanceof HTMLInputElement)) {
        return;
    }

    colorValue.value = colorInput.value;
    preview.style.backgroundColor = colorInput.value;
    preview.textContent = colorInput.value.toUpperCase();
    preview.setAttribute('aria-label', `Aperçu de la couleur ${colorInput.value}`);
});