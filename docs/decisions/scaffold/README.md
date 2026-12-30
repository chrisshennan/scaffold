# Scaffold decisions

Owned by Scaffold and copied into projects; don't edit these in a project.

## architecture
- [0001: A workspace is the tenant, and admin URLs follow from it](0001-workspace-is-the-tenant-and-admin-urls.md)
- [0003: Project-specific changes live in the app, never in the shared bundle](0003-project-specifics-live-in-the-app-not-the-bundle.md)
- [0011: A request's workspace is found by a replaceable resolver](0011-workspace-resolution-is-a-replaceable-resolver.md)

## tooling
- [0002: Keep personal tooling out of committed files](0002-keep-personal-tooling-out-of-committed-files.md)
- [0005: Statically analyse the shared bundle in Scaffold only](0005-analyse-the-shared-bundle-in-scaffold-only.md)

## deployment
- [0004: Deploy files are illustrations; the deploy job runs only when configured](0004-deploy-files-are-illustrations.md)
- [0006: Build on the prebuilt scaffold-php and scaffold-caddy images](0006-build-on-prebuilt-php-and-caddy-images.md)

## testing
- [0007: Don't use Foundry's ResetDatabase in tests; rely on DAMA rollback](0007-no-resetdatabase-in-tests-rely-on-dama-rollback.md)

## ui
- [0008: Site admin UI: one bundle shell, extended by events, built from shared partials](0008-site-admin-ui.md)
- [0009: Public theme: one bundle shell configured by variables, shared page layouts and UI macros](0009-public-theme.md)
- [0010: Scaffold themes are Tailwind-only; theming is tokens, variables and template overrides](0010-tailwind-only-themes.md)

## Superseded
