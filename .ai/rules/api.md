---
paths:
  - 'app/Http/Controllers/Api/**'
---

# Api

## Keep existing API response shapes stable
External tooling at IXPs consumes these endpoints. Do not change the structure, keys or types of an existing API response; add new endpoints or fields additively instead.
