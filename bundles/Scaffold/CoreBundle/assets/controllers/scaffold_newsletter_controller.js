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
                window.location.assign(data.redirect);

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

    showError(message) {
        this.errorTarget.textContent = message;
        this.errorTarget.classList.remove('hidden');
    }
}
