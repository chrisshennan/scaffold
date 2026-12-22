---
status: accepted
date: 2026-12-17
area: ui
---
# 0008: Site admin UI: one bundle shell, extended by events, built from shared partials

**Context:** The `/site-admin` pages were functional but plain: each template rendered its own card markup and extended the app's `base.html.twig`, which in a project with a public site layout put the admin inside the marketing layout. Every project that added an admin section (e.g. Projects) copied a template and edited the dashboard by hand, and Preline's Tailwind variants (`hs-*:`) were not loaded, so its tab/overlay/dropdown styling silently did nothing.

**Decision:**

*Shell*
- Every `/site-admin` page extends `@ScaffoldCore/site/admin/layout.html.twig`, never the app's `base.html.twig`. It is a full HTML document (own `<head>`, `importmap('app')`, `noindex`): fixed left sidebar (off-canvas below `lg` via Preline `hs-overlay`), sticky top bar with breadcrumbs and "View site", flash messages, page header, content.
- Page templates fill blocks: `title` (tab title and default heading), `page_title`, `page_description`, `page_actions` (buttons, right of the heading), `breadcrumbs` (use `ui.breadcrumb`), `content`. A save button in `page_actions` targets the form with `form="scaffold-admin-form"`.

*Extending: events, not template overrides*
- Sidebar: listen to `Scaffold\CoreBundle\Event\SiteAdminMenuBuildingEvent` and `addItem(new MenuItem(group, label, route, icon, priority))`. Groups appear in first-use order (bundle: "Overview", "Content"; reuse `SiteAdminCoreListener::GROUP_*`), items by descending priority (bundle: Blog posts 100, Authors -100, so app items at 0 land between). The item is active for every route sharing its prefix (`app_site_admin_project_*`).
- Dashboard: listen to `SiteAdminDashboardBuildingEvent` and `addStat(new DashboardStat(label, value, description, route, icon, priority))`.
- The sidebar is built once per request by the `scaffold_site_admin_menu()` Twig function.

*Building blocks* (import, don't copy markup)
- `@ScaffoldCore/site/admin/_ui.html.twig` as `ui`: `button_class(variant, size)` (`primary` one per view, `secondary`, `danger`, `ghost`; `sm`/`md`), `link_button`, `status_badge(publishedAt)` (Draft / Scheduled / Published), `status_key`, `avatar(name)`, `card_open`/`card_close`, `empty_state`, `breadcrumb`, `list_toolbar`.
- `@ScaffoldCore/site/admin/_icons.html.twig` as `icons`: `icons.icon(name, class)`, Heroicons outline. `MenuItem`/`DashboardStat` icon names must come from this set (add new ones there).
- Lists: a card containing `ui.list_toolbar()` and a table/list inside `data-controller="scaffold--admin-list"`; each row has `data-scaffold--admin-list-target="row"`, `data-status` (`ui.status_key`) and lowercase `data-search`. Search and status tabs filter client-side; the title cell is `w-full max-w-0` so long titles truncate instead of pushing actions off-screen on mobile. Always render `ui.empty_state` when there is nothing yet.
- Forms: apply `{% form_theme form '@ScaffoldCore/form/scaffold_admin_layout.html.twig' %}` (admin only; public forms keep `scaffold_tailwind_layout`). Labels mark optional fields, help sits under the input, errors under that. Editors use two columns on `lg`: content card left (2/3), side cards right (Publishing, Media, SEO). Content with blog-like fields reuses `@ScaffoldCore/site/admin/blog/_form.html.twig` (`button_label`, `cancel_url`, `title_placeholder`). Delete lives in a separate "Danger zone" card outside the main `<form>` (never nested), with a confirm prompt.
- Controllers add a `success` flash on create, save and delete (`'Post “%s” was saved.'`).

*Visual language* (Tailwind utilities only, no custom CSS)
- Page `bg-gray-50`; surfaces `bg-white rounded-xl shadow-xs ring-1 ring-gray-900/5`; dividers `gray-100`; accent `blue-600`; text `gray-900` / secondary `gray-500`; section labels `text-[11px] uppercase tracking-wider`.
- Dark mode is required: every colour utility has a `dark:` counterpart (neutral palette: page `neutral-950`, surfaces `neutral-900` with `ring-white/10`). New admin markup without `dark:` classes is a bug.

*Theme switch*
- Light / Dark / System segmented control in the top bar (`scaffold--theme` Stimulus controller). The choice is stored in `localStorage` key `scaffold-theme` (default `system`) and applied as the `dark` class on `<html>` (Tailwind's `@custom-variant dark` in `app.css`).
- An inline script in the layout `<head>` applies it before first paint (no flash); the controller applies changes and follows `prefers-color-scheme` while System is selected. Per browser, not per user: no server state.

*Assets*
- `preline/variants.css` is in `importmap.php` and imported at the top of `assets/styles/app.css` (`@import "../vendor/preline/variants.css";`), so `hs-*:` variants compile.
- `assets/scaffold.js` re-runs `HSStaticMethods.autoInit()` on `turbo:load`, so Preline components keep working after Turbo navigations.

**Why:**
- One shell and shared partials keep every Scaffold admin consistent and let a bundle update restyle all projects at once.
- Events let an app add a section with ~15 lines and no template copies, so bundle updates don't conflict with app overrides (decision 0003).
- An admin-only form theme modernises admin forms without changing public forms.
- Dark mode follows the OS by default and needs no account setting, so it works for every admin user with no migration.

**Rejected:**
- **Overriding `site/admin/default/index.html.twig` / a nav partial per project**: copies drift and conflict on every bundle update.
- **EasyAdmin or another admin bundle**: heavier than needed and a second UI paradigm next to Preline/Tailwind.
- **Custom Stimulus sidebar/dropdown**: Preline already ships them once its variants are loaded.
