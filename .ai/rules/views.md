---
paths:
  - 'resources/views/**'
---

# Views

## Move incrementally toward standard Laravel
This is critical infrastructure with legacy layers, moving gradually toward a standard Laravel app. Write new code in standard Laravel style; when editing an existing file, match that file's style and do not refactor beyond the task. Keep changes small, deliberate and tested.

## Actions are forms, not links
Anything that changes data must be submitted as a form with a CSRF token (`csrf_field()`, or `@csrf` in Blade), or by AJAX, which sends the token from the page's `csrf-token` meta tag. Never use a plain link or `document.location`. If it has to look like a link or menu item, submit a form from JavaScript, as `.btn-change-status` does in `patch-panel-port/js/action-dd`.

## Templates are Blade
Write templates in Blade. The only Foil (`*.foil.php`) templates left are two layouts and a helper, kept for the skins of IXPs. To carry a change to a Foil template over to Blade, e.g. from an older pull request, use the `convert-foil-to-blade` skill.

## Every page is tested
`tests/Http/PagesTest.php` checks that every page loads, `EscapedPagesTest.php` that every page escapes its data, and `tests/Browser/PagesTest.php` that every page works in a browser. A new GET route must be added to `tests/Http/Pages/pages.php`, as a page or as an exclusion with a reason.

## Bootstrap 5, on any screen
Pages use Bootstrap 5.3. Its settings, and so our colours and sizes, are in `resources/scss/ixp/_variables.scss`, and our own classes are beside it (`btn-white`, `ixp-filters`, `well`). There is no Tailwind. Every page must fit a screen from 500 pixels wide, which `tests/Browser/PagesTest.php` checks: put wide tables in `table-responsive`, let rows of buttons wrap (`d-flex flex-wrap gap-2`), and avoid fixed widths. After a change to `resources/scss` or `resources/js`, run `npm run build` before the browser tests, or `npm run dev` while working. The output in `public/build` only has to be committed for a release.

## Generated configuration is not HTML
Templates under `api/` and `services/grapher/` generate router, monitoring and other configuration. Never HTML-escape their output (in Blade, use `{!! !!}`, never `{{ }}`), and check whitespace: it is compared byte for byte.

## Skinned templates are an external contract
IXP operators override templates in `resources/skins/{skin}/` by path. Keep template names and the variables passed to them unchanged.

## Configurable customer terminology
Never hard-code "customer" or "member" in UI text. Use `config('ixp_fe.lang.customer.one|many|owner')`, wrapped in `ucfirst()` where a capital is needed.
