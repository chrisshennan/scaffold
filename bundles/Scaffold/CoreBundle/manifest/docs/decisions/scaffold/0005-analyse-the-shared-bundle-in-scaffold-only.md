---
status: accepted
date: 2026-12-01
area: tooling
source: design discussion (backport of downstream changes into Scaffold)
---
# 0005: Statically analyse the shared bundle in Scaffold only

**Context:** PHPStan and Rector currently exclude `bundles/`, where most of the application logic lives. PHP-CS-Fixer already covers it.

**Decision:**
- PHPStan and Rector will cover `bundles/Scaffold/CoreBundle` in Scaffold's own configuration (not yet implemented).
- Downstream projects do not add the bundle to their PHPStan or Rector paths.

**Why:**
- Once the bundle is installed from Packagist it lives in `vendor/`, so a project has no bundle folder of its own to scan.
- Analysing it at its source means each issue is fixed once, for every project.

**Rejected:**
- **Scanning the bundle in every project**: it duplicates the work and stops making sense once the bundle is a vendor package.
