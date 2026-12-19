---
paths:
  - 'app/Services/**'
---

# Services

## Services, providers and pluggable backends
A service is `app/Services/<Name>.php` with subsystem classes in `app/Services/<Name>/`, bound in its own `<Name>ServiceProvider`. Swappable backends implement an interface in `app/Contracts/` and are selected through config.
