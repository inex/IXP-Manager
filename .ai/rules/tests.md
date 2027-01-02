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

## Extend the existing tests for the code under test
Tests mirror `app/` (e.g. `app/Http/Controllers/FooController.php` → `tests/Http/Controllers/FooControllerTest.php`). Add test methods to the existing class for the code you changed, and update existing tests when behaviour changes, rather than writing parallel standalone tests. Create a new test class only when none exists, in the matching directory. Use the `writing-tests` skill.

## Only directories listed in phpunit.xml run
`phpunit.xml` runs only the test directories it lists. Never use `php artisan make:test`, `tests/Feature` or `tests/Unit`: tests created there never run, locally or in CI. Put a new test class in an existing listed directory, and confirm it appears in `./vendor/bin/phpunit --list-tests`.

## Test class and data conventions
Extend `Tests\TestCase` and write `public function testThing(): void` methods. No Pest, `#[Test]` attributes or model factories: use the seeded CI data, the `TestCase` user helpers and API-key constants, and `Model::create()` only for extra records. Reuse the traits in `tests/Trait` (e.g. `ModifiesEnv`). These take precedence over Boost's generic `testing-best-practices` skill.

## Choose the right kind of test
Controllers and APIs: HTTP tests with `actingAs()` and response assertions. Generated output (router and MRTG configuration, IX-F and other API exports, and similar): compare it with the files in `data/ci/known-good/`. UI create/edit/delete flows: the Dusk tests in `tests/Browser`, with page objects in `tests/Browser/Pages`. Rendered pages and view-generated text: the view snapshot tests (`tests/Http/ViewSnapshotTest.php`, cases in `tests/Http/ViewSnapshot/pages.php`); the snapshots are local, so generate them with `IXP_UPDATE_VIEW_SNAPSHOTS=1` before the change, and review every difference after it.
