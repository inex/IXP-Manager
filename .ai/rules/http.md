---
paths:
  - 'app/Http/**'
---

# Http

## Authorize by privilege tier
Access is gated by privilege tier: routes live in tier-specific route files (RouteServiceProvider applies `assert.privilege`), and inline checks use `User::isSuperUser()` / `privs()`. Use Policies only for per-customer, resource-level abilities, with super users allowed through `before()`.

## Flash feedback via AlertContainer
Show user feedback with `AlertContainer::push( $msg, Alert::SUCCESS )` (IXP\Utils\View\Alert); this is what the layout renders. Session flash messages are not displayed.
