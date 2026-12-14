import * as icons from 'lucide';
import { createIcons} from 'lucide';

import './calendar';


document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const passwordToggle = event.target.closest('[data-password-toggle]');
    if (!(passwordToggle instanceof HTMLButtonElement)) {
        return;
    }

    const inputId = passwordToggle.getAttribute('aria-controls');
    const passwordInput = inputId ? document.getElementById(inputId) : null;
    if (!(passwordInput instanceof HTMLInputElement)) {
        return;
    }

    const passwordIsVisible = passwordInput.type === 'text';
    const currentValue = passwordInput.value;

    passwordInput.type = passwordIsVisible ? 'password' : 'text';
    passwordInput.value = currentValue;
    passwordToggle.setAttribute('aria-pressed', String(!passwordIsVisible));
    passwordToggle.setAttribute(
        'aria-label',
        passwordIsVisible
            ? passwordToggle.dataset.labelShow || 'Afficher le mot de passe'
            : passwordToggle.dataset.labelHide || 'Masquer le mot de passe',
    );

    passwordToggle.querySelector('[data-password-icon="show"]')?.toggleAttribute('hidden', !passwordIsVisible);
    passwordToggle.querySelector('[data-password-icon="hide"]')?.toggleAttribute('hidden', passwordIsVisible);
});

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const userMenuToggle = event.target.closest('[data-user-menu-toggle]');
    if (userMenuToggle instanceof HTMLButtonElement) {
        const userMenu = userMenuToggle.closest('[data-user-menu]');
        const userMenuPanel = userMenu?.querySelector('[data-user-menu-panel]');
        if (!(userMenu instanceof HTMLElement) || !(userMenuPanel instanceof HTMLElement)) {
            return;
        }

        const shouldOpen = userMenuPanel.hidden;
        document.querySelectorAll('[data-user-menu]').forEach((menu) => {
            const panel = menu.querySelector('[data-user-menu-panel]');
            const toggle = menu.querySelector('[data-user-menu-toggle]');
            if (panel instanceof HTMLElement) {
                panel.hidden = true;
            }
            if (toggle instanceof HTMLButtonElement) {
                toggle.setAttribute('aria-expanded', 'false');
            }
        });

        if (shouldOpen) {
            userMenuPanel.hidden = false;
            userMenuToggle.setAttribute('aria-expanded', 'true');
        }

        return;
    }

    if (event.target.closest('[data-user-menu]')) {
        return;
    }

    document.querySelectorAll('[data-user-menu]').forEach((menu) => {
        const panel = menu.querySelector('[data-user-menu-panel]');
        const toggle = menu.querySelector('[data-user-menu-toggle]');
        if (panel instanceof HTMLElement) {
            panel.hidden = true;
        }
        if (toggle instanceof HTMLButtonElement) {
            toggle.setAttribute('aria-expanded', 'false');
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    document.querySelectorAll('[data-user-menu]').forEach((menu) => {
        const panel = menu.querySelector('[data-user-menu-panel]');
        const toggle = menu.querySelector('[data-user-menu-toggle]');
        if (panel instanceof HTMLElement && !panel.hidden) {
            panel.hidden = true;
            if (toggle instanceof HTMLButtonElement) {
                toggle.setAttribute('aria-expanded', 'false');
                toggle.focus();
            }
        }
    });
});

/*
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
});*/
createIcons({ icons});

const pageEndIndicator = document.querySelector('[data-page-end]');
const pageEndMarker = pageEndIndicator?.querySelector('.app-page-end__mark');
const hasNextPage = document.querySelector('.app-pagination a[rel="next"]') instanceof HTMLAnchorElement;

if (pageEndIndicator instanceof HTMLElement && pageEndMarker instanceof HTMLElement) {
    pageEndIndicator.hidden = hasNextPage;

    if (!hasNextPage) {
        let lastScrollY = window.scrollY;
        let hasReachedPageEnd = false;

        window.addEventListener('scroll', () => {
            const currentScrollY = window.scrollY;
            const isAtPageEnd = window.innerHeight + currentScrollY >= document.documentElement.scrollHeight - 2;

            if (!isAtPageEnd) {
                hasReachedPageEnd = false;
                pageEndIndicator.classList.remove('app-page-end--elastic');
            } else if (currentScrollY > lastScrollY && !hasReachedPageEnd) {
                hasReachedPageEnd = true;
                pageEndIndicator.classList.add('app-page-end--elastic');
            }

            lastScrollY = currentScrollY;
        }, { passive: true });

        pageEndMarker.addEventListener('animationend', () => {
            pageEndIndicator.classList.remove('app-page-end--elastic');
        });
    }
}