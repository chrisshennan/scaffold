---
status: accepted
date: 2026-12-01
area: tooling
source: design discussion (backport of downstream changes into Scaffold)
---
# 0002: Keep personal tooling out of committed files

**Context:** Contributors use personal tooling (AI assistants, sandboxes, tunnels, private notes) that has no place in a public repository.

**Decision:**
- Personal Make variables and targets go in `Makefile.local`. The Makefile loads it with `-include`, it is gitignored, and the committed Makefile must work without it.
- Personal notes for Claude go in `CLAUDE.local.md`, which is not committed.
- Any other private file is excluded with `.git/info/exclude`, not the public `.gitignore`.
- `Makefile.local` is the only such file listed in `.gitignore`, because the Makefile references it.

**Why:**
- A public `.gitignore` advertises the names of private files.
- `Makefile.local` is optional, so the Makefile works for every contributor whether or not they have one.
- `CLAUDE.local.md` is loaded by Claude Code automatically, so private context never needs committing.

**Rejected:**
- **Personal targets in the committed Makefile**: every contributor would get them and they would be public. This was tried first and reversed.
