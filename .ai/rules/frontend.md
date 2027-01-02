---
paths:
  - 'app/Utils/Http/Controllers/Frontend/**'
---

# Frontend

## EloquentController is legacy: edit, don't extend
This CRUD base class is legacy, and its pages share the generic templates in `resources/views/frontend/`. Keep changes minimal and backwards-compatible with its existing subclasses; do not build new CRUD screens on it.
