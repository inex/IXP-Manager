---
paths:
  - 'app/**'
---

# App

## Move incrementally toward standard Laravel
This is critical infrastructure with legacy layers, moving gradually toward a standard Laravel app. Write new code in standard Laravel style; when editing an existing file, match that file's style and do not refactor beyond the task. Keep changes small, deliberate and tested.

## GPL licence header on PHP files
Every PHP file starts with the IXP Manager GPL v2.0 copyright comment block (current year range). Copy it from a sibling file.

## Strict types
If used, the strict types declaration should be put under the GPL licence header.

New files must use strict types. Old files should not be upgraded to strict types automatically, unless the file has test coverage over each of its entry-points.