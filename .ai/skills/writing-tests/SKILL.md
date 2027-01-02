---
name: writing-tests
description: "Add or update IXP Manager tests so they fit the existing suite. Use whenever you change application code that has or needs tests, add a feature or fix a bug, write any test, or review a pull request that adds or changes tests. Covers finding the existing test class, choosing the kind of test, the conventions (Tests\\TestCase, testThing(): void, seeded CI data, no factories), making sure the test actually runs, and a review checklist. Takes precedence over Boost's generic testing-best-practices skill where they differ."
---

# Writing tests for IXP Manager

New tests must fit into the existing suite. A test that sits apart from it is hard to maintain, and if it is in a directory `phpunit.xml` doesn't list, it never runs at all. Read `.ai/rules/tests.md` too.

## 1. Find the existing tests

Before writing anything, find the tests that already cover the code you are changing:

- The test path mirrors `app/`, e.g. `app/Http/Controllers/Switches/SwitchController.php` → `tests/Http/Controllers/...`. Look in the matching directory first.
- Search `tests/` for the class name, the route name or URL, and the Artisan command signature. API controllers are usually tested in `tests/Api`, and UI flows in `tests/Browser`.
- Read the test class you find: its helpers, `setUp()`, traits and naming.

When behaviour changes, **update the existing tests** that describe it. When adding behaviour, **add test methods to the existing class**. Only create a new test class when no class covers that code. Put it in the matching directory, and copy its structure from a sibling test.

## 2. Choose the kind of test

| You changed | Test it with |
|:--|:--|
| A controller or API endpoint | An HTTP test: `actingAs()` with a seeded user, then response assertions. Cover each privilege level that matters (superuser, customer admin, customer user, logged out). |
| Generated output: router or MRTG configuration, IX-F and other API exports | Compare the output with the file in `data/ci/known-good/`. Update the known-good file only when the output is meant to change, and say so to the user. |
| A Task, Job, Listener, Rule, Policy or Service | A test in the matching `tests/` directory, following the existing tests there. |
| A UI create, edit or delete flow | The Dusk test for that controller in `tests/Browser`. See section 4 for what it must check. |
| A route that changes data | As well as its normal tests, an HTTP test that `GET` is refused (`assertMethodNotAllowed()`) and changes nothing. HTTP tests skip the CSRF check, so only a Dusk test proves that the page sends a valid token. |
| A template (view), or anything that changes a rendered page or view-generated text | The view snapshot tests: `tests/Http/ViewSnapshotTest.php` (cases in `tests/Http/ViewSnapshot/pages.php`) and `tests/Http/SkinViewSnapshotTest.php`. Add a case for a new GET route or an uncovered template. Snapshots are local (not in git): generate them with `IXP_UPDATE_VIEW_SNAPSHOTS=1` before the change, and review every difference after it. |

## 3. Follow the conventions

- Extend `Tests\TestCase`. It migrates the `ixp_ci` database, seeds the CI fixture and wraps each test in a transaction. Don't add database traits.
- Name tests `public function testWhatItChecks(): void`. No Pest, `#[Test]` attributes or `/** @test */`.
- Use the seeded data. Get users with `$this->getSuperUser()`, `$this->getCustAdminUser()` and `$this->getCustUser()`, and API keys with `self::API_KEY_SUPERUSER` and its siblings. There are no model factories: if you need an extra record, create it with `Model::create()` inside the test. If many tests need new shared data, the CI fixture may need updating (see the `update-ci-fixture` skill); ask the user first.
- For different settings, use `Tests\Trait\ModifiesEnv` (`overrideEnv()` before `parent::setUp()`), or `config()->set()` where the code reads config at request time. Reuse the other traits in `tests/Trait`.
- Use Laravel's fakes (`Mail::fake()`, `Http::fake()`, `Storage::fake()`, `Process::fake()`) for external effects, and `partialMock()` only where the existing tests do.
- Use documentation address ranges and ASNs, and `example.com`, for any new test values. The repository is public.
- Start the file with the GPL licence header copied from a sibling test.

A typical HTTP test method:

```php
public function testCustUserCannotListCustomers(): void
{
    $this->actingAs( $this->getCustUser() )
        ->get( route( 'customer@list' ) )
        ->assertStatus( 403 );
}
```

## 4. Dusk tests: prove that forms and the database agree

IXP Manager runs critical infrastructure, so what a user enters must be exactly what is saved. A message such as "Saved" does not prove that. For every form, test **every element**: text, dates, dropdowns, text areas, checkboxes and radio buttons.

1. **Add:** fill in every element, submit, and check every column in the database.
2. **Reopen:** check that the form shows what was saved.
3. **Save without changes:** check that the whole database row is unchanged, apart from `updated_at`.
4. **Edit:** change every element, clear the optional ones, and check that the database has changed to match. Test checkboxes both ticked and unticked, and more than one choice of each radio button.
5. **Nothing else changes:** compare the rows of other records before and after.
6. **Refused input:** check that the form says why, keeps what was entered, and saves nothing.

Also:

- Use characters that break if escaped wrongly: `&`, `"`, `'`, `<` and `>`.
- Log in with `browseAs( 'travis', function( Browser $browser ): void { ... } )`. It also fails the test if a page had a JavaScript error or a failed request.
- Wait for a condition (`waitForText()`, `waitForLocation()`, `waitForModal()`), not a fixed time (`pause()`).
- Write several short tests rather than one long one, so that a failure points to its cause.
- Check that a new test can fail: break the template or code on purpose, and make sure the test notices.

`tests/Browser/PatchPanelPortControllerTest.php` is an example; see `testEdit()`.

## 5. Make sure it runs

1. Run the test class: `./vendor/bin/phpunit tests/Path/To/ThingTest.php`.
2. For a new class, confirm PHPUnit actually finds it: `./vendor/bin/phpunit --list-tests | grep ThingTest`. No output means its directory isn't in a `phpunit.xml` test suite; move it into one that is.
3. Run the full suite before finishing: `./vendor/bin/phpunit`. The `tests/Tasks` tests are critical and must pass.

## Reviewing tests in a pull request

Check each test the change adds or modifies:

- [ ] It is in the existing test class for the code under test, or in a new class in the matching directory only because none existed.
- [ ] Existing tests were updated where behaviour changed, rather than parallel tests added alongside them.
- [ ] It runs: its directory is listed in `phpunit.xml`, and it appears in `--list-tests`. Nothing is in `tests/Feature` or `tests/Unit`.
- [ ] It extends `Tests\TestCase`, uses `testThing(): void` naming, and uses no factories, Pest or new database traits.
- [ ] It uses the seeded users, API keys and data, and the existing traits and helpers, rather than re-implementing them.
- [ ] It tests behaviour at the right level (HTTP, known-good comparison or Dusk), with meaningful assertions, not just `assertStatus( 200 )` on a page that always loads.
- [ ] Known-good files changed only where the output was meant to change.
- [ ] Dusk tests check every form element against the database after adding, saving without changes, and editing (section 4).
- [ ] Nothing that changes data can be done with a `GET` request.
- [ ] No real data, secrets or internal details, and the GPL header is present.
