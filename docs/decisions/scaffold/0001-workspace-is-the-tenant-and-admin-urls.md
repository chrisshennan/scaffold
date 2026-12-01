---
status: accepted
date: 2026-12-01
area: architecture
source: design discussion (backport of downstream changes into Scaffold)
---
# 0001: A workspace is the tenant, and admin URLs follow from it

**Context:** Projects run either single-site (the workspace is in the path) or multi-site (one subdomain per workspace). Admin URLs and the login screen had been mixed up between workspace admin and application admin.

**Decision:**
- A workspace is the tenant, and every user belongs to at least one workspace.
- Workspace admin lives at `/workspace/{id}/admin` (single-site) or `<workspace>.<domain>/admin` (multi-site). The same access and subscription rules apply in both.
- Application (site) admin lives under `/site-admin/*` and is protected by `ROLE_SITE_ADMIN` through an anchored `access_control` rule (`^/site-admin(/|$)`).
- `/admin/login` and `/admin/logout` are the login for everyone. There is no site-admin login: application admins belong to a special system workspace.
- `/site/admin` was renamed to `/site-admin` with no alias (a breaking change).

**Why:**
- Tenant equals workspace, so the same rules hold however the workspace is resolved (path or subdomain).
- Every user already has a workspace, so a second login screen adds nothing.

**Rejected:**
- **A separate `/site-admin/login`**: not needed, since application admins sign in through a workspace like everyone else.
