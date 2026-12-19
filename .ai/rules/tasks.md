---
paths:
  - 'app/Tasks/**'
---

# Tasks

## Task classes for generators and updaters
Config/file generators and batch updaters are plain classes here: they take their subject model in the constructor and expose a single `generate()` / `render()` / `update()` entry point. Callers instantiate them with `new`.
