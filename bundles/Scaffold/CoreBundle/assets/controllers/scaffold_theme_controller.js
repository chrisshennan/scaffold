import { Controller } from '@hotwired/stimulus';

/*
 * Light / dark / system theme switch for the site admin (decision scaffold/0008).
 * The choice is kept in localStorage ("scaffold-theme"); the inline script in the admin layout's <head> applies it
 * before first paint, this controller applies changes and follows the OS setting while "system" is selected.
 */
const KEY = 'scaffold-theme';

export default class extends Controller {
    static targets = ['option'];

    connect() {
        this.media = window.matchMedia('(prefers-color-scheme: dark)');
        this.onSystemChange = () => this.current() === 'system' && this.apply('system');
        this.media.addEventListener('change', this.onSystemChange);
        this.apply(this.current());
    }

    disconnect() {
        this.media.removeEventListener('change', this.onSystemChange);
    }

    choose(event) {
        const theme = event.currentTarget.dataset.themeValue;
        try { localStorage.setItem(KEY, theme); } catch (e) { /* private mode: still apply for this page */ }
        this.apply(theme);
    }

    current() {
        try { return localStorage.getItem(KEY) || 'system'; } catch (e) { return 'system'; }
    }

    apply(theme) {
        const dark = theme === 'dark' || (theme === 'system' && this.media.matches);
        document.documentElement.classList.toggle('dark', dark);
        document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
        this.optionTargets.forEach((option) => option.setAttribute('aria-checked', String(option.dataset.themeValue === theme)));
    }
}
