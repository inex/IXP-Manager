---
paths:
  - 'resources/views/**'
---

# Views

## Move incrementally toward standard Laravel
This is critical infrastructure with legacy layers, moving gradually toward a standard Laravel app. Write new code in standard Laravel style; when editing an existing file, match that file's style and do not refactor beyond the task. Keep changes small, deliberate and tested.

## Configurable customer terminology
Never hard-code "customer" or "member" in UI text. Use `config('ixp_fe.lang.customer.one|many|owner')`, wrapped in `ucfirst()` where a capital is needed.
