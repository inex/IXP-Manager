---
name: convert-foil-to-blade
description: "Convert IXP Manager Foil templates (resources/views/**/*.foil.php) to Blade with no change in output. Use when migrating any Foil view, layout, partial or generated-configuration template to Blade, when reviewing such a conversion, or when a view snapshot test (Tests\\Http\\ViewSnapshotTest, SkinViewSnapshotTest) fails after a template change. Covers the order of work, the Foil-to-Blade construct mapping, escaping, whitespace in generated configuration, skins, and how to prove the output is unchanged. Not for restyling pages or the Bootstrap 5 work, which come later."
---

# Convert Foil templates to Blade

IXP Manager is moving from Foil (`*.foil.php`) to Laravel's stock Blade (`*.blade.php`). The goal of this phase is a **straight swap**: every page looks and behaves exactly as before, and every generated configuration is byte-for-byte identical. Restyling, Bootstrap 5, removing Tailwind or jQuery, and refactoring markup are separate, later work. Do not mix them in.

Read `.ai/rules/views.md` too.

## The safety net

Nothing is converted without proof that its output did not change:

- `tests/Http/ViewSnapshotTest.php` requests every snapshotted URL as each user type (guest, custuser, custadmin, superuser) and compares the normalised output with `data/ci/known-good/views/`. The cases, and every GET route that is not snapshotted with the reason why, are in `tests/Http/ViewSnapshot/pages.php`.
- `tests/Http/EscapingViewSnapshotTest.php` requests the pages again with `<`, `&` and quotes in every free text field. The CI fixture has none, so **only this test notices a page that stopped escaping its data**, or escapes it twice. `<x-raw>` in one of its snapshots means that something was not escaped.
- `tests/Http/SkinViewSnapshotTest.php` does the same with the shipped skins (`inex`, `example`, `docker`).
- Generated configuration under `/api/` and `/admin/api/` is compared **byte for byte**. Pages are compared as HTML with whitespace collapsed (see `SnapshotNormaliser`).
- `tests/Tasks/Router/*` and `tests/Tasks/Rir/GeneratorTest.php` compare router configurations and RIR objects with `data/ci/known-good/`.
- Dusk tests (`tests/Browser`) cover create/edit/delete flows; they are run before releases.

The snapshots in `data/ci/known-good/views/` are local and not in git. Before converting anything, make sure they exist and were generated from the unconverted Foil code; if they are missing the comparison is **skipped**, which proves nothing. Git keeps no history of them, so never overwrite one before you have seen how the output differs.

A snapshot difference is a failure. Either fix the template, or, if the change is intended (e.g. an escaping fix), regenerate that one snapshot with `IXP_UPDATE_VIEW_SNAPSHOTS=1`, check the diff by eye, and explain it in the commit message. Never regenerate snapshots wholesale to make a failure go away.

## Order of work

Work one area (one controller or feature's views) at a time, one commit per area.

1. **Check coverage first.** Find every template in the area (`find resources/views/<area> -name '*.foil.php'`) and every place it is rendered: `view( '...' )` in controllers, `$t->insert( '...' )` in other templates, the frontend CRUD base views (`EloquentController::resolveTemplate()` checks `{feParams->viewFolderName}/{tpl}`, then `frontend/{tpl}`), mailables, Artisan commands and skins. If a template is not exercised by a snapshot case, **add a case first**, in `tests/Http/ViewSnapshot/pages.php` (and seed data in `database/seeders/Tests/ViewSnapshotDataSeeder.php` if needed), and generate its snapshot **from the Foil version** before converting. A template you cannot cover (e.g. it needs SNMP) must be listed as uncovered in the commit message.
2. **Convert** the templates (mapping below), and **delete** the `.foil.php` file. A leftover Foil file is no longer used by Laravel, but would mislead whoever reads or skins it.
3. **Run** the snapshot tests for the area (`./vendor/bin/phpunit tests/Http/ViewSnapshotTest.php --filter '<url fragment>'`), then the whole of `ViewSnapshotTest`, `EscapingViewSnapshotTest` and `SkinViewSnapshotTest`, and the area's Dusk test if there is one and Dusk is available.
4. **Record** the commit: the exact paths to stage and a draft commit message (see `AGENTS.md`); never commit yourself.

### What can include what during the transition

- **Blade can include Foil**: `@include( 'x' )` finds `x.foil.php` and gives it the page's variables as `$t->name`.
- **Foil can insert Blade**: `$t->insert( 'x' )` and `insertif()` find templates as Laravel does, in the skin and then in the defaults, whichever of the two they are (`IXP\Utils\Foil\Template`). So templates can be converted in any order, and an IXP's own Foil page can still insert a partial that is now Blade.
- **A layout is needed in both** for as long as Foil pages use it: `layouts/ixpv4` has a `.foil.php` and a `.blade.php`, which `tests/Http/BladeLayoutTest.php` compares for every kind of user. Change both or neither. `services/lg/layout` is the same, for the looking glass pages of an IXP's skin. In every other case, delete the Foil file.
- If a directory has both, Laravel (`view()`, `@include`, `@extends` and Foil's `insert()`) uses the Blade one, and only Foil's own `layout()` uses the Foil one.
- A Blade page whose layout is a Foil template in an IXP's skin still works: `IXP\Services\FoilEngine` gives the page's sections to it.
- A Foil **partial** that a Blade page includes cannot add to the page's sections. Convert a partial that does so together with its page.

## Construct mapping

| Foil | Blade | Notes |
|:--|:--|:--|
| `<?php $this->layout( 'layouts/ixpv4' ) ?>` | `@extends( 'layouts/ixpv4' )` | Must be the first line. |
| `<?php $this->section( 'content' ) ?> ... <?php $this->stop() ?>` / `replace()` | `@section( 'content' ) ... @endsection` | Replaces the layout's default content. |
| `<?php $this->section( 'scripts' ) ?> ... <?php $this->append() ?>` | `@section( 'scripts' ) ... @endsection` | The layouts have no default content, so `@parent` is not needed. If a page has two sections of the same name, Foil outputs both but Blade only the first: merge them. |
| In a layout: `<?php $this->section( 'x' ) ?>default<?php $this->stop() ?>` | `@section( 'x' )default@show` | Or `@yield( 'x' )` when there is no default. |
| `<?= $t->insert( 'x', [ 'a' => 1 ] ) ?>` | `@include( 'x', [ 'a' => 1 ] )` | Both pass the parent's variables too. |
| `<?= $t->insertif( 'x' ) ?>` | `@includeIf( 'x' )` | |
| `$t->name` / `$this->name` | `$name` | Every variable the controller passes. |
| `isset( $t->name )` | `isset( $name )` | Foil's `strict_variables` throws on an undefined `$t->name`, so templates test with `isset()`. Keep the same test; do not switch to `??` or `@isset` unless output is identical. |
| `<?= $t->ee( $x ) ?>` | `{{ $x }}` | Same `htmlspecialchars()` flags as Laravel's `e()`. |
| `<?= $t->ee( $x, 'js' ) ?>`, `<?= $t->ee( $x, 'attr' ) ?>` | `{!! ViewHelper::js( $x ) !!}`, `{!! ViewHelper::attr( $x ) !!}` | The same output as Foil. Never `{{ }}`, which would escape it again. `ee( ee( $x, 'html' ), 'js' )` is `ViewHelper::js( e( $x ) )`. |
| `<?= $x ?>` (raw) | `{!! $x !!}` or `{{ $x }}` | See escaping below. |
| `<?php if( ... ): ?> ... <?php endif; ?>` | `@if( ... ) ... @endif` | Likewise `foreach`, `for`, `while`, `else`, `elseif`. |
| `<?php /* PHP */ ?>` | `@php ... @endphp` | Prefer moving logic into the controller only if output is unchanged and the task allows it; otherwise keep it. |
| `<?= $t->alerts() ?>` | `{!! AlertContainer::html() !!}` | |
| `$t->asNumber()`, `$t->scaleBits()`, `$t->softwrap()`, `$t->resellerMode()`, ... | `ViewHelper::asNumber()`, ... | The same functions, in `IXP\Utils\View\ViewHelper`. `asNumber()` and `whoisPrefix()` return HTML, so use `{!! !!}`. |
| `$t->bird()->x()`, `$t->grapher()->x()` | `BirdHelper::x()`, `GrapherHelper::x()` | In `IXP\Utils\View`. `GrapherHelper::scale()` returns `&nbsp;`, so use `{!! !!}`. |
| `<?= csrf_field() ?>`, `<?= route( ... ) ?>`, `<?= config( ... ) ?>` | `@csrf` is fine only if output is identical; otherwise `{!! csrf_field() !!}`, `{{ route( ... ) }}` | Laravel helpers work unchanged. |

### Escaping in HTML views

Foil is configured with `autoescape => false`, so `<?= $x ?>` outputs raw. Blade's `{{ }}` escapes.

- `<?= $t->ee( $x ) ?>` becomes `{{ $x }}`, always.
- `<?= $x ?>` with plain data (names, numbers, IPs, dates) becomes `{{ $x }}`. With the CI data this usually renders identically; where it does not, the snapshot shows it and the commit must say that output is now escaped (an XSS hardening, intended).
- `<?= $x ?>` where `$x` is HTML by design (Former output, `$t->insert()`, markdown rendered by Parsedown, helpers that return markup, `json_encode()` for scripts) becomes `{!! $x !!}`.
- Inside `<script>` blocks keep exactly what Foil output: raw `<?= $x ?>` becomes `{!! $x !!}`, `ee( $x )` becomes `{{ $x }}`. Changing how JavaScript receives data is not part of this phase.

Watch for these in pages:

- `<?= route( ... ) ?>` with a query string becomes `{{ route( ... ) }}`, whose `&` is now `&amp;`. That is correct HTML and works the same.
- Values that contain HTML need `{!! !!}`: the QR codes for 2FA, the separators in the list and view pages of the frontend, the help texts of the settings.
- `selected="selected"` chosen by a condition needs `{!! !!}`, or its quotes are escaped.
- `@else` and `@endif` need a space before any word that follows. `badge-@elsedanger` is not compiled.
- `@parsedown( ... )` is a Blade directive too. To suppress its warnings in an expression, write `@\parsedown( ... )`.
- An included name has no extension: `'a/b.foil.php'` becomes `'a/b'`.
- Pages whose layout is `services/lg/layout` start their `content` and `scripts` sections with `@parent`, as that layout has content of its own.

### Generated configuration (BIRD, MRTG, Nagios, DNS, RIR, sflow, TACACS, ...)

These are compared byte for byte, and a wrong byte can break a route server or monitoring.

- **Never use `{{ }}`.** Use `{!! !!}` for every echo. HTML escaping would turn `<`, `>` and `&&` in BIRD filters, and `&` in names, into entities.
- **Newlines after echoes differ.** Raw PHP drops the newline straight after `?>`; Blade keeps it after `{{ }}` and `{!! !!}`. Directive lines (`@if`, `@foreach`, `@endif`, `@php`) drop it like raw PHP. So a Foil line ending in `<?= $x ?>` joined onto the next line, and the same line in Blade does not. Rewrite the Blade so the output is identical (e.g. put the joined text on the same line), and prove it with the byte-for-byte snapshot or known-good test.
- **Laravel trims whitespace from the start of every rendered Blade template**, included ones too; Foil does not. Put the blank lines and indentation that a template starts with before the `@include` in the template that includes it, or two lines may be joined.
- **A template's own variables share their names with the page's.** `$t->protocol` and `$protocol` are two variables in Foil but one in Blade: rename the template's own.
- Blade drops a `#!` at the very start of a template: write `{!! '#!' !!}`.
- A directive needs a non-word character before it: `NAME@else` is not compiled, `{!! 'NAME' !!}@else` is.
- Watch for text Blade would compile: `@` followed by a directive name (`@include`, `@if`, `@php`, ...) and `{{`, `{!!`, `{{--`. Escape it with `@@` or `@{{` if it must appear literally.

## Skins and external contracts

IXP operators override templates by placing files with the same path under `resources/skins/{skin}/` (searched before `resources/views`). During the deprecation period their `.foil.php` overrides keep working, even where the default is now Blade, because Laravel looks in the skin directory first. That only holds if:

- **view names do not change**: keep every template's path and name;
- **the variables passed to a skinnable template do not change**: names and meaning. Treat them like an API response shape. Pay particular attention to partials operators are told to skin in the documentation: route server per-ASN filters (`api/v4/router/server/*/f_import_as*`, `f_export_as*`), RIR objects, Nagios and TACACS templates, MRTG `custom-header` / `custom-footer`, `content/*`, `layouts/header-documentation`, `layouts/footer-content`, `dashboard/dashboard-info`, the LoA and emails.

`SkinViewSnapshotTest` must keep passing.

## Review checklist

- [ ] Every template in the area had snapshot coverage before conversion, or the gap is stated in the commit.
- [ ] The `.foil.php` files are deleted; no view was renamed.
- [ ] `ViewSnapshotTest`, `EscapingViewSnapshotTest` and `SkinViewSnapshotTest` pass with no snapshot changed, or each changed snapshot is intended and explained.
- [ ] Generated configuration uses `{!! !!}` only, and its byte-for-byte snapshots are unchanged.
- [ ] No markup, CSS class, JavaScript or behaviour change beyond the conversion.
