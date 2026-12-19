---
paths:
  - 'app/Events/**'
---

# Events

## Register listeners explicitly
Event discovery is disabled. Every listener must be registered in `EventServiceProvider::$listen` (or `$subscribe`), otherwise it never fires.
