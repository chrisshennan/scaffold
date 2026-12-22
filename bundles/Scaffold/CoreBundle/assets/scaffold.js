import ScaffoldMarkdownTextareaController from './controllers/scaffold_markdown_textarea_controller.js';
import ScaffoldNewsletterController from './controllers/scaffold_newsletter_controller.js';
import ScaffoldAdminListController from './controllers/scaffold_admin_list_controller.js';
import ScaffoldThemeController from './controllers/scaffold_theme_controller.js';
import 'preline';

// Export a function that accepts the Stimulus application instance
export function registerScaffoldControllers(application) {
    // Manually register the controller
    application.register('scaffold--markdown-textarea', ScaffoldMarkdownTextareaController);
    application.register('scaffold--newsletter', ScaffoldNewsletterController);
    application.register('scaffold--admin-list', ScaffoldAdminListController);
    application.register('scaffold--theme', ScaffoldThemeController);
}
// Preline binds its components (overlay, dropdown, tabs...) on page load only; re-bind after Turbo navigations.
document.addEventListener('turbo:load', () => window.HSStaticMethods?.autoInit());
