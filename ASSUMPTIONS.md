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
