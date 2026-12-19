---
paths:
  - 'app/Models/Aggregators/**'
---

# Aggregators

## Aggregators hold complex query logic
Put complex, multi-table or reused query logic in a `<Model>Aggregator` class that extends the model and exposes only static methods (see README.md here). Scopes and single-row helpers stay on the model; short one-off queries stay in the controller.
