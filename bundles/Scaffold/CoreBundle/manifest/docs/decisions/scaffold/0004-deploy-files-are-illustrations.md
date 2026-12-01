---
status: accepted
date: 2026-12-01
area: deployment
source: design discussion (backport of downstream changes into Scaffold)
---
# 0004: Deploy files are illustrations; the deploy job runs only when configured

**Context:** The Scaffold repository has no production site to deploy to, but projects copy its CI and compose files as a starting point.

**Decision:**
- `config/deploy/*` and the `deploy_production` CI job are examples for projects to adapt.
- The job runs only when the `PROD_SSH_HOST` variable is defined, so it is skipped in this repository.
- The full deployment guide is documentation on the project documentation site, not in this repository.
- Example files use placeholders (`example.com`, `[your@email.address]`), never real hostnames.

**Why:**
- This repository has nothing to deploy to, but projects still need a working template.
- Gating on a variable keeps one file correct for both cases, with no separate copy for projects.

**Rejected:**
- **Removing the deploy files from the template**: projects would have to rebuild them from scratch.
