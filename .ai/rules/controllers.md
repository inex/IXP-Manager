---
paths:
  - 'app/Http/Controllers/**'
---

# Controllers

## EloquentController is legacy: edit, don't extend
When editing an existing `EloquentController` (Eloquent2Frontend) subclass, follow its hook contract (`feInit()`, `listGetData()`, `checkForm()`, `doStore()`/`doUpdate()`, `#[\Override]`). Do not build new CRUD screens on it; write a standard Laravel controller instead.
