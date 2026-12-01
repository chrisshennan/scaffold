---
status: accepted
date: 2026-12-01
area: architecture
source: design discussion (backport of downstream changes into Scaffold)
---
# 0003: Project-specific changes live in the app, never in the shared bundle

**Context:** Projects built from Scaffold had edited their copy of `bundles/Scaffold/CoreBundle` (a hardcoded site name and email address, branded templates). The bundle is to be installed from Packagist, where local edits would be lost.

**Decision:**
- `bundles/Scaffold/CoreBundle` contains generic code only: no project names, hosts, email addresses or branding.
- Project-specific behaviour goes through `scaffold_core` configuration, events, or app-level overrides (`src/` subclasses, `templates/bundles/ScaffoldCoreBundle/`).
- If a project needs a hook the bundle doesn't have, add the hook to the bundle here, then override it in the project.
- Check: searching `bundles/` for a downstream project's name finds nothing.

**Why:**
- Edits made inside a vendor-installed bundle disappear on `composer update`.
- One generic bundle means a project can take updates without resolving conflicts, which is the problem the Packagist package is meant to remove.

**Rejected:**
- **Per-project forks of the bundle**: they conflict on every sync.
