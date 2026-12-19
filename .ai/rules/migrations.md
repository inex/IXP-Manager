---
paths:
  - 'database/migrations/**'
---

# Migrations

## Legacy table and key names
Table and column names predate Laravel and don't follow its conventions (e.g. `cust`, `switch`, `vlanid`). Reference existing tables and key columns by their actual names; never assume Laravel's pluralised or `_id` naming.
