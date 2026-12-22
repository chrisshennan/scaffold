import { Controller } from '@hotwired/stimulus';

/*
 * Client-side search and status filter for site admin lists (decision scaffold/0008).
 * Rows: data-scaffold--admin-list-target="row" data-status="published|scheduled|draft" data-search="lowercase text".
 */
export default class extends Controller {
    static targets = ['row', 'search', 'tab', 'count', 'noMatch'];

    connect() {
        this.status = 'all';
        this.apply();
    }

    filter(event) {
        if (event.currentTarget.dataset.status) {
            this.status = event.currentTarget.dataset.status;
            this.tabTargets.forEach((tab) => tab.classList.toggle('active', tab === event.currentTarget));
        }
        this.apply();
    }

    apply() {
        const query = this.hasSearchTarget ? this.searchTarget.value.trim().toLowerCase() : '';
        let visible = 0;

        this.rowTargets.forEach((row) => {
            const show = (this.status === 'all' || row.dataset.status === this.status)
                && (query === '' || (row.dataset.search || '').includes(query));
            row.hidden = !show;
            if (show) visible++;
        });

        if (this.hasCountTarget) this.countTarget.textContent = visible;
        if (this.hasNoMatchTarget) this.noMatchTarget.hidden = visible > 0 || this.rowTargets.length === 0;
    }
}
