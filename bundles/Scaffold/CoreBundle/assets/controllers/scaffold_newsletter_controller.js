import {Controller} from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['form', 'button', 'error'];
    static values = {url: String};

    connect() {
        this.formTarget.addEventListener('submit', (event) => this.submit(event));
    }

    async submit(event) {
        event.preventDefault();

        this.errorTarget.classList.add('hidden');
        const originalText = this.buttonTarget.textContent;
        this.buttonTarget.textContent = 'Hold on tight!';
        this.buttonTarget.disabled = true;

        const payload = Object.fromEntries(new FormData(this.formTarget).entries());

        try {
            const response = await fetch(this.urlValue, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                body: JSON.stringify(payload),
            });

            if (response.ok) {
                const data = await response.json();
                this.trackSignupThen(() => window.location.assign(data.redirect));

                return;
            }

            let message = 'Sorry, something went wrong. Please try again.';
            try {
                message = (await response.json()).error || message;
            } catch (e) {
                // keep the generic message
            }
            this.showError(message);
        } catch (e) {
            this.showError('Sorry, something went wrong. Please try again.');
        }

        this.buttonTarget.textContent = originalText;
        this.buttonTarget.disabled = false;
    }

    // Sends a "Newsletter Signup" event when Plausible is loaded (scaffold_core.analytics.plausible), then runs next.
    // The redirect waits for Plausible's callback, at most 1s, so a blocked or slow script never stops the signup.
    trackSignupThen(next) {
        if (typeof window.plausible !== 'function') {
            next();

            return;
        }

        let done = false;
        const once = () => {
            if (!done) {
                done = true;
                next();
            }
        };
        window.plausible('Newsletter Signup', {callback: once});
        setTimeout(once, 1000);
    }

        showError(message) {
        this.errorTarget.textContent = message;
        this.errorTarget.classList.remove('hidden');
    }
}
