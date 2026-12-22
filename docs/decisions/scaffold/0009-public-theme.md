---
status: accepted
date: 2026-12-18
area: ui
---
# 0009: Public theme: one bundle shell configured by variables, shared page layouts and UI macros

**Context:** The public side (home, blog, pricing, legal, auth, newsletter, account) looked dated and each page carried its own markup, so pages shipped by the bundle (privacy, terms, pricing, login) felt disjointed from the project's own pages. Projects copied the navbar and footer to change links, and those copies drifted on every bundle update.

**Decision:**

*Shell*
- `@ScaffoldCore/base.html.twig` is the public shell: skip link, announcement, sticky header (`navbar`), `main` (`page_header`, `container_class`, `body`), `pre_footer`, `footer`, `body_end`. The app's `templates/base.html.twig` extends it and **only configures** it.
- Configuration is top-level `{% set %}` variables in the app's base (they reach the parent template):
  - `theme_nav`: `[{label, href, external?, active?}]` header links (active defaults to "path starts with `href`").
  - `theme_cta`: `{label, href, external?}` or `null`; the default is "My account" when logged in, else "Get started" when registration is enabled.
  - `theme_login` ("Log in" link; default: logged out and registration enabled), `theme_logo` (image URL, else a gradient monogram), `theme_credit` ("Built with Scaffold", bool).
  - `theme_social`: `[{label, href, icon}]`, icons `x`, `bluesky`, `github`, `linkedin`.
  - `theme_footer_columns`: `[{title, links: [{label, href, external?}]}]`.
- Head content goes in the `seohead`, `favicon` and `head` blocks; scripts at the end of the body in `body_end`. Remove the sponsor strip with `{% block announcement %}{% endblock %}`.
- `baseLogin.html.twig` is the auth shell (brand, centred `max-w-md` column, Privacy/Terms footer, `noindex`). It reads `theme_logo` too; an app sets it in its own `templates/baseLogin.html.twig` that extends `@ScaffoldCore/baseLogin.html.twig`.

*Page layouts* (every page extends one, so bundle and app pages match)
- `@ScaffoldCore/layout/page.html.twig`: header on the glow with `page_eyebrow`, `page_title` (the h1, also the tab title), `page_lead`, `page_meta`; `page_width` (`max-w-6xl` default, `max-w-3xl` for reading) and `page_align` (`left`/`center`). Legal pages, pricing, indexes, newsletter and account pages use it; long text goes in `<article class="{{ site.prose_class() }}">`.
- `@ScaffoldCore/layout/article.html.twig`: blog posts and similar: back link, meta, title, lead, author, image, `article_body` (prose), `article_footer`, `article_after`.
- Pages that need a hero (home) override `main`.

*Building blocks* (import, don't copy markup)
- `@ScaffoldCore/layout/_ui.html.twig` as `site`: `button_class(variant, size)` / `link_button` (rounded-full; `primary`, `secondary`, `ghost`, `inverse`), `eyebrow`, `gradient_text`, `glow` (parent needs `relative isolate`), `section_header`, `post_card`, `reading_minutes`, `card_open`/`card_close`, `input_class`/`label_class`/`checkbox_class`, `alert`, `prose_class`, `social_icon`.
- Components in `layout/components/`: `ctaBand` (dark call-to-action band), `planGrid` (pricing cards, last plan featured), `statusIcon`, `themeSwitch`, `themeInit`.
- Public forms keep `form/scaffold_tailwind_layout.html.twig`, restyled to the same tokens.

*Visual language* (Tailwind utilities only)
- Brand colours are tokens in `assets/styles/app.css` `@theme`: `--color-brand-50..950` (default indigo) and `--color-accent-200..900` (default sky, the gradient partner). Templates use `brand-*` / `accent-*`, never a named palette colour for the accent, so **a project rebrands by changing those values only**.
- Page `white` / `neutral-950`; cards `rounded-2xl ring-1 ring-gray-900/5`, lifting on hover; text `gray-900` / secondary `gray-600`.
- Dark mode is required, as in the admin (decision 0008): same `scaffold--theme` controller and `scaffold-theme` localStorage key, applied before paint by `themeInit`, switch in the footer. New public markup without `dark:` classes is a bug.

*Overriding*
- Change links, logo and footer with the variables, colours with the tokens. Override a whole template in `templates/bundles/ScaffoldCoreBundle/` only when the variables can't express it.

**Why:**
- One shell and shared layouts make bundle pages (legal, pricing, auth) look like the project's own pages with no copies.
- Variables instead of overridden partials keep projects in sync with bundle updates (decision 0003).
- Colour tokens give each project its own brand without touching templates.
- A startup-style look (pill buttons, gradient accents, card grids) suits the SaaS/indie products Scaffold is used for.

**Rejected:**
- **Copying `navbar`/`footer` per project**: drifts and conflicts on every update (what this replaces).
- **Twig globals or bundle config for nav/footer links**: links need `path()` and app routes, which template variables handle without PHP config.
- **A separate CSS theme file / custom CSS classes**: Tailwind utilities plus tokens are enough and keep one styling approach with the admin.
