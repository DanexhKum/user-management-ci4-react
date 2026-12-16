# User Management — CodeIgniter 4 + React

A user management app built as a technical test: a JSON REST API in CodeIgniter 4
and a React + TypeScript frontend that consumes it.

> Work in progress. Full setup instructions, API reference and design decisions
> will be added once the backend and frontend are complete.

## Stack

- **Backend:** CodeIgniter 4.7, PHP 8.1+, MySQL
- **Frontend:** React + TypeScript (Vite)

## Repository layout

```
backend/    CodeIgniter 4 REST API
frontend/   React + TypeScript client
```

## Database setup (one-time, as MySQL root)

The app connects as a dedicated user with rights on its own two databases only,
not as root. It has no global `CREATE` privilege, so the databases are created
here rather than with `php spark db:create`.

```sql
CREATE DATABASE user_management      CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE user_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'um_user'@'localhost' IDENTIFIED BY 'choose-a-password';

GRANT ALL PRIVILEGES ON user_management.*      TO 'um_user'@'localhost';
GRANT ALL PRIVILEGES ON user_management_test.* TO 'um_user'@'localhost';
```

Then copy `backend/.env.example` to `backend/.env` and set both
`database.*.password` values to the password chosen above.

## Security: never run development mode on a public server

`CI_ENVIRONMENT = development` makes CodeIgniter return full error details,
including stack traces with the request object, whose server variables
contain **every `.env` value, including the database password**. Use it only
on your own machine.

Any server reachable by others must set `CI_ENVIRONMENT = production`. There,
`display_errors` is off and an unexpected error returns only its status code
with an empty body; the details go to `backend/writable/logs/`.

The API also answers client mistakes itself (malformed JSON → 400, unknown
route → 404) so they never reach the error handler in any mode.

See [ASSUMPTIONS.md](ASSUMPTIONS.md) for decisions made where the spec was silent.
