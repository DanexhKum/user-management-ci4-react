# Assumptions & decisions

Decisions made where the specification was silent or ambiguous, with the reason for each.

## Data model

| # | Assumption | Reason |
|---|---|---|
| 1 | The spec's `USER` entity is stored in a table named `users`. | CodeIgniter convention is plural, lowercase table names. |
| 2 | Users are hard-deleted (no soft deletes). | A soft-deleted row would keep its email reserved by the unique index and make "deleted" vs "not found" ambiguous for 404s. |
| 3 | Gender is one of `male`, `female`, `other`, stored lowercase in a `VARCHAR(20)`. The list lives only in `App\Enums\Gender`. | The spec says "required" but gives no values. Keeping the list in code (not a MySQL `ENUM`) means changing it is a one-file edit with no migration, and validation and seeder can never disagree. |
| 4 | `id` is `INT UNSIGNED`; `age` is `TINYINT UNSIGNED`, with the 1–120 range enforced by validation. | INT covers ~4 billion users; TINYINT stores any human age in 1 byte. CI4's Forge has no `CHECK` constraint API, and `UNSIGNED` already rejects negatives. |
| 5 | `telephone` is a nullable `VARCHAR(30)`. | Optional field; a string keeps `+` and leading zeros that a numeric column would drop. |

## Seed data

| # | Assumption | Reason |
|---|---|---|
| 1 | Seeded data must always pass the API's own validation rules. | Otherwise the first edit of a seeded user in the UI fails with a 422 the user did not cause. Telephones are therefore generated as `+1` followed by 10 digits (not Faker's free-form `phoneNumber()`, which produces extensions such as `x123`), and chunk 3's name rule must accept apostrophes, hyphens and spaces (e.g. `O'Keefe`, `Mary-Jane`). |
| 2 | `UserSeeder` empties the `users` table before inserting, and refuses to run when `ENVIRONMENT` is `production`. | A fixed Faker seed produces the same emails every run, so a second run would violate the unique index without the truncate. The guard stops that truncate from ever destroying real data. |
| 3 | Faker is a dev-only dependency (`require-dev`). | Fake data has no place in production; a `composer install --no-dev` build cannot run the seeder, which is intended. |

## Repository

| # | Assumption | Reason |
|---|---|---|
| 1 | Monorepo with `backend/` and `frontend/` folders. | One clone runs the whole app; reviewers see both halves together. |
| 2 | `backend/composer.lock` is committed. | This is an application, not a library: a fresh clone must install the exact versions that were tested. |
| 3 | One root `.gitignore`; CI4's own `backend/.gitignore` was removed after checking every rule is covered by the root file. | Two ignore files for one folder can drift and contradict each other. |

## Database

| # | Assumption | Reason |
|---|---|---|
| 1 | Dev database `user_management`, test database `user_management_test`, both `utf8mb4` / `utf8mb4_unicode_ci`, set explicitly for both connection groups in `.env`. | Tests must never touch dev data; `utf8mb4` stores any Unicode name (MySQL's `utf8` is the deprecated 3-byte `utf8mb3`). CI4 stamps the connection collation onto every table it creates, so the connection must match the database or tables end up with a different collation from their database. |
| 2 | Tests run against MySQL, not CI4's default in-memory SQLite. | Tests should exercise the same engine, unique index and collation as the real app. The `tests` group is therefore fully overridden in `.env` (driver, empty prefix, charset). |
| 3 | The app connects as a least-privilege user (`um_user`) with rights on its two databases only; databases are created once by root. | A leaked app credential cannot touch other databases on the server. |
