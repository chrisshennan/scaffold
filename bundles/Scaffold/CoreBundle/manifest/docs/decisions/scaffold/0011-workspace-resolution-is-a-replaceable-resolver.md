---
status: accepted
date: 2026-12-30
area: architecture
---
# 0011: A request's workspace is found by a replaceable resolver

**Context:** Decision 0001 says the subscription and access rules are the same however a workspace is addressed (path or subdomain), but subscription enforcement only understood the path form `/workspace/{id}/...`. A multi-site project had to fork the listener, and its fork picked the user's first workspace instead of the one the subdomain names.

**Decision:**
- `Scaffold\CoreBundle\Workspace\WorkspaceResolverInterface::resolve(Request): ?ResolvedWorkspace` answers which workspace a request's subscription must be enforced for, and where its subscribe page is. `null` means nothing to enforce: not workspace admin, the subscribe flow itself, or no valid workspace.
- The bundle ships `PathWorkspaceResolver` (`/workspace/{id}`) as the default, aliased in the bundle's services.
- A multi-site project implements the interface and aliases it in its own `services.yaml`. The bundle ships no generic subdomain resolver.
- Implementations decode and validate input before any lookup, and fail closed by returning `null`.
- The subscription enforcement listener only asks the resolver; it holds no URL knowledge.

**Why:**
- The rules in 0001 stay in one place; only "which workspace is this request for" varies.
- Turning a subdomain into a workspace (a slug, a noticeboard, a site) is project data the bundle can't know, so it belongs in the app (0003).

**Rejected:**
- **A config-only subdomain switch**: it still needs a project-specific lookup, so every project would write one anyway.
- **Editing or forking the listener in the project**: conflicts on every sync, against 0003.

**Consequences:**
- A subdomain project also excludes the bundle's path-based `Controller/Workspace/` routes (they reuse the same route names) and supplies its own subscribe and cancel controllers.
- The shared plan templates take `workspace` as optional so they render in both modes.
