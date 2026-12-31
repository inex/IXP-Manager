---
paths:
  - 'resources/views/**'
---

# Views

## Move incrementally toward standard Laravel
This is critical infrastructure with legacy layers, moving gradually toward a standard Laravel app. Write new code in standard Laravel style; when editing an existing file, match that file's style and do not refactor beyond the task. Keep changes small, deliberate and tested.

## Actions are forms, not links
Anything that changes data must be submitted as a form with a CSRF token (`csrf_field()`, or `@csrf` in Blade), or by AJAX, which sends the token from the page's `csrf-token` meta tag. Never use a plain link or `document.location`. If it has to look like a link or menu item, submit a form from JavaScript, as `.btn-change-status` does in `patch-panel-port/js/action-dd`.

## Foil is being replaced by Blade
Write new views in Blade. Foil (`*.foil.php`) templates are being converted to Blade with no change in output: use the `convert-foil-to-blade` skill for any conversion, and do not add new Foil-specific patterns. Restyling and the move to stock Bootstrap 5 are separate, later work.

## Prove that output is unchanged
`tests/Http/ViewSnapshotTest.php`, `EscapingViewSnapshotTest.php` and `SkinViewSnapshotTest.php` compare every page and every view-generated configuration with snapshots in `data/ci/known-good/views/`. The snapshots are local and not in git: generate them with `IXP_UPDATE_VIEW_SNAPSHOTS=1` before changing a template, then run the tests after. A change must leave them passing, or differ only where it is meant to, with the reason in the commit message. These tests are for the migration to Blade only, and go when it is done. Without snapshots the comparison is skipped, so a skipped run proves nothing about output. A new GET route must be added to `tests/Http/ViewSnapshot/pages.php`, as a case or as an exclusion with a reason.

## Generated configuration is not HTML
Templates under `api/` and `services/grapher/` generate router, monitoring and other configuration. Never HTML-escape their output (in Blade, use `{!! !!}`, never `{{ }}`), and check whitespace: it is compared byte for byte.

## Skinned templates are an external contract
IXP operators override templates in `resources/skins/{skin}/` by path. Keep template names and the variables passed to them unchanged.

## Configurable customer terminology
Never hard-code "customer" or "member" in UI text. Use `config('ixp_fe.lang.customer.one|many|owner')`, wrapped in `ucfirst()` where a capital is needed.
