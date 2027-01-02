---
paths:
  - 'resources/views/**'
---

# Views

## Move incrementally toward standard Laravel
This is critical infrastructure with legacy layers, moving gradually toward a standard Laravel app. Write new code in standard Laravel style; when editing an existing file, match that file's style and do not refactor beyond the task. Keep changes small, deliberate and tested.

## Actions are forms, not links
Anything that changes data must be submitted as a form with a CSRF token (`csrf_field()`, or `@csrf` in Blade), or by AJAX, which sends the token from the page's `csrf-token` meta tag. Never use a plain link or `document.location`. If it has to look like a link or menu item, submit a form from JavaScript, as `.btn-change-status` does in `patch-panel-port/js/action-dd`.

## Configurable customer terminology
Never hard-code "customer" or "member" in UI text. Use `config('ixp_fe.lang.customer.one|many|owner')`, wrapped in `ucfirst()` where a capital is needed.
