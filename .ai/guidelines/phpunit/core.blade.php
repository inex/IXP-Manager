@php
/** @var \Laravel\Boost\Install\GuidelineAssist $assist */
@endphp
@scoped(['tests/**'])
# PHPUnit

This project overrides Boost's default PHPUnit guidance (see `.ai/guidelines/phpunit/core.blade.php`).

- This project uses PHPUnit test classes extending `Tests\TestCase`, with `public function testThing(): void` methods.
- Do not use `make:test`: it creates `tests/Feature` or `tests/Unit`, which `phpunit.xml` does not run. Add tests to the existing test class for the code under test, mirroring the `app/` path. Use the `writing-tests` skill.
- Read `.ai/rules/tests.md` for this project's conventions. Where Boost's `testing-best-practices` skill differs (e.g. factories, `LazilyRefreshDatabase`, plain `PHPUnit\Framework\TestCase`, test naming), this project's conventions take precedence.

## Running Tests

- Run tests with `{{ $assist->binCommand('phpunit') }}`. `php artisan test` is not available.
- Run the narrowest set of tests that covers the change: pass a file path or `--filter=testName`.
- Rerun a test after each change to it.
@endscoped
