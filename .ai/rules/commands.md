---
paths:
  - 'app/Console/Commands/**'
---

# Commands

## Command base class and signatures
Artisan commands extend `IXP\Console\Commands\Command` (or the area's base class), live in an `Area/` subfolder, and use the signature `area:kebab-case-action`. Operators script against these signatures, so never rename existing ones.
