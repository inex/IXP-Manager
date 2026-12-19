---
paths:
  - 'app/Utils/Http/Controllers/Frontend/**'
---

# Frontend

## EloquentController is legacy: edit, don't extend
This CRUD base class is legacy and tied to the Foil views being migrated to Blade. Keep changes minimal and backwards-compatible with its existing subclasses; do not build new CRUD screens on it.
