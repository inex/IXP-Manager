---
paths:
  - 'app/Models/**'
---

# Models

## Legacy table and key names
Table and column names predate Laravel and don't follow its conventions (e.g. `cust`, `switch`, `vlanid`). Always set `protected $table` and pass foreign/owner key columns explicitly in relationships.

## Audit-log user-editable models with Observable
Add `use Observable;` (IXP\Traits\Observable) to user-editable models so creates, updates and deletes are written to the `Log` model. Do not write ad-hoc observers for audit logging.

When a model implementing `Observable` is saved, updated or deleted, Eloquent model methods must be used instead of building queries with the Query Builder so the associated logs are created.