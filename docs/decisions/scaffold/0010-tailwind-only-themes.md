---
status: accepted
date: 2026-12-22
area: ui
---
# 0010: Scaffold themes are Tailwind-only; theming is tokens, variables and template overrides

**Context:** Decisions 0008 and 0009 build the site admin and public theme from Tailwind utilities, Preline and shared Twig macros. That assumes Tailwind throughout but was never stated as a constraint, so "a new theme" could be read as a different CSS framework, which the bundle can't support.

**Decision:**
- Scaffold's bundle templates are Tailwind-only. Other CSS frameworks are out of scope, and the bundle has no theme-switching layer.
- A project changes the look at three levels, in order of preference:
  1. Brand colours: the `--color-brand-*` / `--color-accent-*` tokens in `assets/styles/app.css` (public theme, 0009).
  2. Structure and content of the public shell: the `theme_*` variables and blocks in the app's `templates/base.html.twig` (0009).
  3. Whole templates: override in `templates/bundles/ScaffoldCoreBundle/` only when the first two can't express it.
- The `_ui` macros are the shared building blocks. A replacement look reuses their names and signatures.
- Two things sit outside the tokens and are changed by hand when rebranding: the site admin accent (`blue-600`, 0008) and the hex values in `emails/base.html.twig` (email clients can't use Tailwind or CSS variables).

**Consequences:** Rebranding is cheap and stays inside Tailwind. Using another CSS framework means replacing the bundle's templates in the app, with no help from the bundle. If that need appears, supersede this record with a framework-neutral layer.
