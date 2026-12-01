---
status: accepted
date: 2026-12-01
area: testing
source: design discussion (test-suite hang investigation in a downstream project)
---
# 0007: Don't use Foundry's ResetDatabase in tests; rely on DAMA rollback

**Context:** In a project built on Scaffold, the full PHPUnit suite hung indefinitely.
A MySQL process list showed two connections from one PHP process: one idle holding a
table metadata lock, and one stuck on `DROP DATABASE`.

**Decision:**
- Tests must not use `Zenstruck\Foundry\Test\ResetDatabase`.
- Isolation comes from DAMA DoctrineTestBundle (static connection, per-test transaction
  rollback). Create data with Foundry `Factories` only.
- `tests/Unit/Architecture/NoResetDatabaseTest.php` enforces this.

**Why:**
- `ResetDatabase` drops and recreates the database on a second connection while DAMA's
  static connection from an earlier test class still holds a metadata lock, so the drop
  waits forever (a same-process deadlock).
- In the project where it was found, the only test classes using it were the ones that
  hung. Removing it took the full suite from hanging to about 22 seconds.
- Every other test already relies on DAMA rollback, so this is the consistent pattern.
- Caveat: the exact earlier class leaking the lock was not isolated.

**Rejected:**
- **Run `ResetDatabase` classes in a separate PHPUnit invocation**: it keeps a second
  isolation mechanism and a CI/Makefile split to maintain.
