# Assumptions & decisions

Decisions made where the specification was silent or ambiguous, with the reason for each.

## Data model

| # | Assumption | Reason |
|---|---|---|
| 1 | The spec's `USER` entity is stored in a table named `users`. | CodeIgniter convention is plural, lowercase table names. |
| 2 | Users are hard-deleted (no soft deletes). | A soft-deleted row would keep its email reserved by the unique index and make "deleted" vs "not found" ambiguous for 404s. |

## Repository

| # | Assumption | Reason |
|---|---|---|
| 1 | Monorepo with `backend/` and `frontend/` folders. | One clone runs the whole app; reviewers see both halves together. |
| 2 | `backend/composer.lock` is committed. | This is an application, not a library: a fresh clone must install the exact versions that were tested. |
| 3 | One root `.gitignore`; CI4's own `backend/.gitignore` was removed after checking every rule is covered by the root file. | Two ignore files for one folder can drift and contradict each other. |

## Database

| # | Assumption | Reason |
|---|---|---|
| 1 | Dev database `user_management`, test database `user_management_test`, both `utf8mb4`. | Tests must never touch dev data; `utf8mb4` stores any Unicode name (MySQL's `utf8` is the deprecated 3-byte `utf8mb3`). |
| 2 | Tests run against MySQL, not CI4's default in-memory SQLite. | Tests should exercise the same engine, unique index and collation as the real app. The `tests` group is therefore fully overridden in `.env` (driver, empty prefix, charset). |
| 3 | The app connects as a least-privilege user (`um_user`) with rights on its two databases only; databases are created once by root. | A leaked app credential cannot touch other databases on the server. |
