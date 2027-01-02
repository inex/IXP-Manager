---
paths:
  - 'resources/views/**'
---

# Views

## Move incrementally toward standard Laravel
This is critical infrastructure with legacy layers, moving gradually toward a standard Laravel app. Write new code in standard Laravel style; when editing an existing file, match that file's style and do not refactor beyond the task. Keep changes small, deliberate and tested.

## Actions are forms, not links
Anything that changes data must be submitted as a form with a CSRF token (`csrf_field()`, or `@csrf` in Blade), or by AJAX, which sends the token from the page's `csrf-token` meta tag. Never use a plain link or `document.location`. If it has to look like a link or menu item, give it `data-ixp-submit`, or `data-ixp-confirm="..."` to ask a question first: see `resources/js/confirm.js`.

## Templates are Blade
Write templates in Blade. The only Foil (`*.foil.php`) templates left are two layouts and a helper, kept for the skins of IXPs. To carry a change to a Foil template over to Blade, e.g. from an older pull request, use the `convert-foil-to-blade` skill.

## Every page is tested
`tests/Http/PagesTest.php` checks that every page loads, `EscapedPagesTest.php` that every page escapes its data, and `tests/Browser/PagesTest.php` that every page works in a browser. A new GET route must be added to `tests/Http/Pages/pages.php`, as a page or as an exclusion with a reason.

## Bootstrap 5, on any screen
Pages use Bootstrap 5.3. Its settings, and so our colours and sizes, are in `resources/scss/ixp/_variables.scss`, and our own classes are beside it (`btn-white`, `ixp-filters`, `well`). There is no Tailwind. Pages can be light or dark: use Bootstrap's variables and classes (`var(--bs-body-color)`, `var(--bs-gray-100)`, `bg-body`), never fixed colours, and `ixp-on-light` for images that need a white background. Every page must fit a screen from 500 pixels wide, which `tests/Browser/PagesTest.php` checks: put wide tables in `table-responsive`, let rows of buttons wrap (`d-flex flex-wrap gap-2`), and avoid fixed widths. After a change to `resources/scss` or `resources/js`, run `npm run build` before the browser tests, or `npm run dev` while working. The output in `public/build` only has to be committed for a release.

## Scripts are files, without jQuery
There is no jQuery. The script of a page is a file in `resources/js/pages/`, loaded with `@include( 'layouts/page-script', [ 'script' => 'customer/edit', 'data' => [ ... ] ] )`, and gets that data with `pageData( 'customer/edit' )`. Never put PHP in a script, and never write a `<script>` or an attribute such as `onclick` in a template: the content security policy (`app/Http/Middleware/ContentSecurityPolicy.php`) blocks them. First see if an attribute does it: `data-ixp-list` (a table that can be sorted and searched), `data-ixp-confirm`, `data-ixp-go`, `data-ixp-checked-shows`, `data-ixp-fill`, `data-ixp-copy-to` and the class `chzn-select` (a dropdown that can be searched). What scripts share is in `resources/js/*.js`: `dom`, `requests`, `dialogs`, `dropdowns`, `forms`. Put text from a server in a page with `textContent` or `make()`, never with `innerHTML`.

## Generated configuration is not HTML
Templates under `api/` and `services/grapher/` generate router, monitoring and other configuration. Never HTML-escape their output (in Blade, use `{!! !!}`, never `{{ }}`), and check whitespace: it is compared byte for byte.

## Skinned templates are an external contract
IXP operators override templates in `resources/skins/{skin}/` by path. Keep template names and the variables passed to them unchanged.

## Links to the documentation
Use `documentation_url( 'features/irrdb/' )`, in PHP code too, and never a link to `docs.ixpmanager.org/latest/` or to a fixed version: it links to the version that is installed. In `config/ixp_fe_settings.php`, `docs_url` is only the path. Comments, and the generated configuration, keep `latest`.

## Configurable customer terminology
Never hard-code "customer" or "member" in UI text. Use `config('ixp_fe.lang.customer.one|many|owner')`, wrapped in `ucfirst()` where a capital is needed.
