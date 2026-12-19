---
name: update-ci-fixture
description: "Regenerate the CI test database fixture (data/ci/ci_test_db_data.sql) so it matches the schema after new or changed migrations. Use when a migration adds, removes or changes columns or tables, when tests fail while seeding CiTestDataSeeder (unknown column, missing default, foreign key errors), or when a feature needs new rows in the shared test data. Not for writing the migration itself, or for the known-good output files in data/ci/known-good."
---

# Update the CI test fixture

`Tests\TestCase` runs every migration on a fresh database, then `CiTestDataSeeder` executes `data/ci/ci_test_db_data.sql`. That file is a **data-only** `mysqldump`: it holds no schema. When a migration changes a table, the fixture must be re-dumped through the new schema, or seeding fails and every test fails with it.

The procedure: build the database at the **old** schema, load the **old** data, apply the **new** migrations so they transform the data the way they will on a real installation, then dump the result.

## Safety

- Work only in the dedicated CI database, which is `ixp_ci` in `.env.ci`. Step 2 drops it. Before any destructive step, confirm the database name with the user. Never touch the database configured in `.env`.
- Run every artisan command with `--env=ci`, so Laravel reads `.env.ci` and leaves `.env` alone.
- The fixture is published in a public repository. Rows you add must be obviously fake: documentation ranges (`192.0.2.0/24`, `198.51.100.0/24`, `203.0.113.0/24`, `2001:db8::/32`), private-use ASNs (`64496`–`64511`) and `example.com`. Never add real customer data, secrets or real credentials.
- Test users use bcrypt hashes with cost 4 to keep tests fast. Copy an existing test user's hash; don't generate one at the default cost.
- Don't commit unless the user asks.

## Steps

Take the connection details (host, user, password) from `.env.ci` and use them in place of `<mysql-args>` below.

1. **Identify the new migrations.** These are the files in `database/migrations/` that the current fixture predates. Usually they are the files this branch adds: `git diff --name-only --diff-filter=A main -- database/migrations`. Confirm the list with the user.

2. **Recreate the empty database:**
   ```sh
   mysql <mysql-args> -e "DROP DATABASE IF EXISTS ixp_ci; CREATE DATABASE ixp_ci CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

3. **Migrate to the old schema.** Temporarily move the new migration files from step 1 out of `database/migrations/` into a scratch directory outside the repository. Note where they went. Then:
   ```sh
   php artisan migrate --env=ci --force
   ```

4. **Load the old data:**
   ```sh
   mysql <mysql-args> ixp_ci < data/ci/ci_test_db_data.sql
   ```
   This must load cleanly. If it fails, the fixture was already out of sync before this change. Stop and tell the user.

5. **Apply the new migrations.** Move the files back to `database/migrations/` and check `git status` shows them restored. Then:
   ```sh
   php artisan migrate --env=ci --force
   ```

6. **Add new test data, if the change needs it.** Insert any rows the new feature's tests need, following the safety rules above. Prefer the existing test customers and users over creating new ones.

7. **Dump the data.** Use a `mysqldump` matching the MySQL 8.0 server; the existing file's header records the version used last time:
   ```sh
   mysqldump --ignore-table=ixp_ci.migrations --no-create-info --complete-insert --no-create-db --skip-triggers <mysql-args> ixp_ci > data/ci/ci_test_db_data.sql
   ```

## Verify

1. Review `git diff data/ci/ci_test_db_data.sql`. Apart from the dump header, every change should be explained by the new migrations or by rows you added deliberately. Look into any unexplained churn before going further.
2. Run the test suite without browser tests. Tests only run when `.env` is a copy of `.env.ci`. If it isn't, ask the user to back up their `.env` and swap it; never do this yourself. The `tests/Tasks` tests are critical and must pass:
   ```sh
   ./vendor/bin/phpunit --filter '/^((?!Tests\\Browser).)*$/'
   ```
3. If generated configuration changed on purpose, the files in `data/ci/known-good/` may also need updating. That is a separate decision for the user, not part of this procedure.

Background: the "Updating sample data" section of <https://docs.ixpmanager.org/latest/dev/ci/>.
