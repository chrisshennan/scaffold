# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this repo is

**Scaffold** is a Symfony 7.4 / PHP 8.5 / Tailwind CSS boilerplate for bootstrapping new SaaS-style projects. Its documentation lives at https://buildwithscaffold.com/docs.

This repo is unusual in that it is both:
1. The **project template itself** (this repo, `chrisshennan/scaffold`), which downstream sites are created from.
2. Home to `bundles/Scaffold/CoreBundle`, a real Symfony bundle (`scaffold/core-bundle`) containing almost all of the actual application logic (entities, controllers, forms, services, templates). It's wired in via a Composer path repository (symlinked, see `composer.json`).

Sibling sites built from this scaffold (e.g. `noticeboards.info`, `buildwithscaffold.com`) share the same `CoreBundle`. `sync.sh` and `exclude-from-sync.txt` at the repo root are used to rsync `bundles/` changes back and forth between sibling projects — this is how fixes/features made in one site's CoreBundle get reintegrated into this template and vice versa. Recent commit history on this branch (`chore/reintegrate`, `feat: reintegrating recent changes from other projects`) is this exact workflow. Be mindful that changes under `bundles/Scaffold/CoreBundle` may be intended to flow back to other projects.

## Direction and sibling projects

Scaffold is a personal framework on top of Symfony, giving a standardised way of working across all of the owner's projects. Syncing `bundles/` between this repo (source of truth / starter kit) and the child projects has been manual with conflict resolution.

**End goal:** publish `scaffold/core-bundle` as a vendor package on Packagist so projects run `composer update scaffold/core-bundle` instead of copying `bundles/`. Prerequisites: (1) standardise the ongoing projects, (2) upgrade Symfony 7.4 → 8.x, PHPUnit etc., (3) decide on namespacing.

Tenancy model: a workspace is the tenant. Workspace admin is `<workspace>.domain/admin` in multi-site projects (noticeboards.info) and `/workspace/{id}/admin` in single-site projects. Application (site) admin is `/site-admin/*` (ROLE_SITE_ADMIN). There is no separate site-admin login: `/admin/login` and `/admin/logout` are the workspace login for everyone, and application admins belong to a special system workspace.

Scaffold itself targets a single URL (or two: brochure + app) and does not handle subdomains out of the box, but must be extensible enough for projects that need them — expect to make some routes/functionality switchable so single-site and multi-site modes don't conflict.

## Architecture: template vs. bundle split

- `src/` (namespace `App\`) is the **thin project-level app**. Its `Entity`, `Repository`, and `Controller` classes mostly just extend the equivalent class from `Scaffold\CoreBundle`, e.g.:
  ```php
  // src/Entity/Author.php
  class Author extends \Scaffold\CoreBundle\Entity\Author {}
  ```
  This lets a downstream project override/extend bundle behavior (add fields, override methods) while still tracking upstream bundle changes.
- `bundles/Scaffold/CoreBundle/src/` (namespace `Scaffold\CoreBundle\`) is where the real logic lives: `Entity`, `Repository`, `Controller` (split into `Admin/`, `Site/`, `Site/Admin/`), `Form`, `Service`, `Context`, `DTO/Config`, `Twig` extensions, `DependencyInjection` (bundle config/extension).
- `src/Entity/*.php.dist`, `src/Repository/*.php.dist` etc. are the "pristine" versions of the App-level override files, kept alongside the real (gitignored-pattern but currently tracked) files so a project can diff local customizations against the template default.
- **Manifest sync mechanism**: `bundles/Scaffold/CoreBundle/manifest/` contains canonical copies of project-root config (Dockerfile, Makefile, compose.yaml, CI config, etc.) and app-level scaffolding files (`manifest/manifest.json` lists every mapped file). The console command `scaffold:asset-manager:sync` (backed by `Scaffold\CoreBundle\Service\ManifestManager`) copies files from `manifest/` into the project root, refusing to overwrite modified files unless `--force`/`-f` is passed. `bundles/Scaffold/CoreBundle/manifest/first-run.sh` is what runs this during `make initialize` on a brand new project.
- Bundle configuration is exposed under the `scaffold_core` key (see `config/packages/scaffold_core.yaml`, schema in `bundles/Scaffold/CoreBundle/src/DependencyInjection/Configuration.php`) and is consumed via `Scaffold\CoreBundle\Context\SiteContext`, which wraps typed `DTO\Config\*Configuration` value objects (site info, privacy policy, terms & conditions).
- Frontend stack: Symfony AssetMapper + Stimulus (`assets/controllers/`, `assets/controllers.json`) + Tailwind (`symfonycasts/tailwind-bundle`), not Webpack/Node.

## Commands

Everything runs inside Docker via `docker compose run --rm php ...`; the `Makefile` wraps the common ones — prefer `make <target>` over raw docker/composer commands.

```bash
make start                    # docker compose up -d
make start-rebuild            # rebuild images and restart
make stop

make composer-install
make composer-update

make cache-clear
make tailwind-build
make tailwind-watch           # rebuild on change

make reset-dev-database       # drop, create, migrate, load fixtures (APP_ENV=dev)
make reset-test-database      # drop, create, migrate (APP_ENV=test)
make validate                 # doctrine:schema:validate

make tests                    # warms test cache then runs the full PHPUnit suite
make phpstan                  # phpstan analyse (level 6, src/ + tests/; bundles/ excluded for now)
make phpstan-generate-baseline
make php-cs-fixer-dry-run
make php-cs-fixer-apply
make rector-dry-run
make rector-apply

make initialize               # first-run.sh + composer install + tailwind build + start + reset dbs (new project bootstrap)
```

To run a single test or a narrower PHPStan/Rector scope, drop into the container and call the underlying binary directly, e.g.:
```bash
docker compose run --rm php bash -c "APP_ENV=test ./vendor/bin/phpunit --filter=BlogContentRepositoryTest"
docker compose run --rm php bash -c "./bin/console scaffold:asset-manager:sync --force"
```

## Testing notes

- PHPUnit config: `phpunit.xml.dist`. Bootstraps `App\Kernel` under `APP_ENV=test`, uses `DAMA\DoctrineTestBundle` (wraps each test in a transaction/rollback) and `Zenstruck\Foundry` (see `src/Factory`, `src/Story/AppStory.php`) for fixture data.
- `SYMFONY_DEPRECATIONS_HELPER=max[direct]=0` — direct deprecations fail the build.
- Tests live under `tests/Unit` and `tests/Functional`, including coverage for bundle classes (`tests/Unit/Scaffold/CoreBundle/...`) even though the bundle itself isn't yet in the PHPStan analysis path.

## Coding standards

- PHP `declare(strict_types=1)` everywhere; PHP-CS-Fixer uses `@Symfony` rule set plus `yoda_style` (equality only) and forced global namespace imports for classes/constants/functions — run `make php-cs-fixer-apply` rather than hand-formatting.
- PHPStan level 6 with a checked-in baseline (`phpstan-baseline.neon`) for pre-existing issues; don't widen the baseline for new code.
- CI (`.gitlab-ci.yml`) runs `doctrine:schema:validate`, `phpstan analyse`, and the full PHPUnit suite with coverage against a real MySQL 8.0.45 service — keep entity/migration changes in sync (`doctrine:migrations:diff` after entity edits) so schema validation doesn't fail in CI.

## Decisions

Technical decisions and why they were made are in `docs/decisions/` (see `docs/decisions/README.md`), in two separately numbered series: `scaffold/` (framework and shared bundle, owned by Scaffold and copied into projects by `scaffold:asset-manager:sync`) and `project/` (this project's own).
Before designing or building a feature, check both indexes for the areas it touches and follow the records. In this repository new decisions go in `scaffold/`. Use the `record-decision` skill to add new ones.
