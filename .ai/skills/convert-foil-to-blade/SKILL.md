---
name: convert-foil-to-blade
description: "Convert a Foil template (*.foil.php) to Blade with no change in output. Use for a pull request or branch that still changes Foil templates, now that ours are all Blade, or to convert the skin of an IXP. Covers the Foil-to-Blade construct mapping, escaping, and whitespace in generated configuration."
---

# Convert Foil templates to Blade

IXP Manager's own templates have all been converted from Foil (`*.foil.php`) to Blade (`*.blade.php`). This is for what is left: pull requests and branches from before that, and the skins of IXPs. The result must give the same output.

**A change to a Foil template that has since been converted:** make the same change in the `.blade.php` file, using the mapping below. Git may apply the change to the Blade file by itself without a conflict, leaving Foil code (`<?= $t->ee( ... ) ?>`) that does not work there, so look at every changed line.

**A whole template:** convert it, delete the `.foil.php` file, and compare the output of the two for the same data, with characters such as `<`, `&` and quotes in it. Then run `tests/Http/PagesTest.php` and `tests/Http/EscapedPagesTest.php`.

## What can include what

- **Blade can include Foil**: `@include( 'x' )` finds `x.foil.php` and gives it the page's variables as `$t->name`.
- **Foil can insert Blade**: `$t->insert( 'x' )` and `insertif()` find templates as Laravel does, in the skin and then in the defaults, whichever of the two they are (`IXP\Utils\Foil\Template`). So templates can be converted in any order, and an IXP's own Foil page can still insert a partial that is now Blade.
- **There is one page layout**, `layouts/ixpv4.blade.php`. `layouts/ixpv4.foil.php` only gives the sections of a skin's Foil page to it, and `tests/Http/BladeLayoutTest.php` checks that both give the same page. `services/lg/layout` is still in both, for the looking glass pages of an IXP's skin: change both or neither. In every other case, delete the Foil file.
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
- `<?= $x ?>` with plain data (names, numbers, IPs, dates) becomes `{{ $x }}`. Where that changes the output, the commit must say that output is now escaped (an XSS hardening, intended).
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
- **Newlines after echoes differ.** Raw PHP drops the newline straight after `?>`; Blade keeps it after `{{ }}` and `{!! !!}`. Directive lines (`@if`, `@foreach`, `@endif`, `@php`) drop it like raw PHP. So a Foil line ending in `<?= $x ?>` joined onto the next line, and the same line in Blade does not. Rewrite the Blade so the output is identical (e.g. put the joined text on the same line), and prove it with the known-good test.
- **Laravel trims whitespace from the start of every rendered Blade template**, included ones too; Foil does not. Put the blank lines and indentation that a template starts with before the `@include` in the template that includes it, or two lines may be joined.
- **A template's own variables share their names with the page's.** `$t->protocol` and `$protocol` are two variables in Foil but one in Blade: rename the template's own.
- Blade drops a `#!` at the very start of a template: write `{!! '#!' !!}`.
- A directive needs a non-word character before it: `NAME@else` is not compiled, `{!! 'NAME' !!}@else` is.
- Watch for text Blade would compile: `@` followed by a directive name (`@include`, `@if`, `@php`, ...) and `{{`, `{!!`, `{{--`. Escape it with `@@` or `@{{` if it must appear literally.

## Skins and external contracts

IXP operators override templates by placing files with the same path under `resources/skins/{skin}/` (searched before `resources/views`). During the deprecation period their `.foil.php` overrides keep working, even where the default is now Blade, because Laravel looks in the skin directory first. That only holds if:

- **view names do not change**: keep every template's path and name;
- **the variables passed to a skinnable template do not change**: names and meaning. Treat them like an API response shape. Pay particular attention to partials operators are told to skin in the documentation: route server per-ASN filters (`api/v4/router/server/*/f_import_as*`, `f_export_as*`), RIR objects, Nagios and TACACS templates, MRTG `custom-header` / `custom-footer`, `content/*`, `layouts/header-documentation`, `layouts/footer-content`, `dashboard/dashboard-info`, the LoA and emails.

`tests/Http/SkinPagesTest.php` and `tests/Utils/Foil/TemplateTest.php` must keep passing.

## Review checklist

- [ ] The `.foil.php` files are deleted; no view was renamed.
- [ ] The output of the two versions was compared with the same data, including characters that need escaping.
- [ ] Generated configuration uses `{!! !!}` only, and its known-good files are unchanged.
- [ ] `PagesTest`, `EscapedPagesTest` and `SkinPagesTest` pass.
- [ ] No markup, CSS class, JavaScript or behaviour change beyond the conversion.
