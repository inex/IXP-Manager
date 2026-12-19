---
paths:
  - 'tests/**'
---

# Tests

## Move incrementally toward standard Laravel
This is critical infrastructure with legacy layers, moving gradually toward a standard Laravel app. Write new code in standard Laravel style; when editing an existing file, match that file's style and do not refactor beyond the task. Keep changes small, deliberate and tested.

## Use the seeded CI test database
`Tests\TestCase` already migrates and seeds the fixed CI SQL fixture (CiTestDataSeeder); do not add your own database traits. Use the seeded users and API-key helpers on TestCase (e.g. `getSuperUser()`, `getCustUser()`).

## GPL licence header on PHP files
Every PHP file starts with the IXP Manager GPL v2.0 copyright comment block (current year range). Copy it from a sibling file.
