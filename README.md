# User Management — CodeIgniter 4 + React

A user management app built as a technical test: a JSON REST API in
CodeIgniter 4 and a React + TypeScript frontend that consumes it.

```
backend/    CodeIgniter 4.7 REST API (PHP, MySQL)
frontend/   React 19 + TypeScript client (Vite)
```

## Prerequisites

| Tool | Version | Why this version |
|---|---|---|
| PHP | 8.2+ with `intl`, `mbstring`, `mysqli`, `curl` | CodeIgniter 4.7 requires PHP `^8.2` |
| Composer | 2.x | |
| MySQL | 8.x | Developed on 8.4 |
| Node.js | 22.22+ | React Router 8 requires Node `>=22.22` |

## 1. Database (one-time, as MySQL root)

The app connects as a dedicated user with rights on its own two databases
only. That user has no global `CREATE` privilege, so root creates the
databases here rather than `php spark db:create`.

```sql
CREATE DATABASE user_management      CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE user_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'um_user'@'localhost' IDENTIFIED BY 'choose-a-password';

GRANT ALL PRIVILEGES ON user_management.*      TO 'um_user'@'localhost';
GRANT ALL PRIVILEGES ON user_management_test.* TO 'um_user'@'localhost';
```

`user_management_test` is used only by the automated tests, which rebuild it
on every run. Your dev data is never touched.

## 2. Backend

```bash
cd backend
composer install
cp .env.example .env          # then set both database.*.password values
php spark migrate
php spark db:seed UserSeeder  # 20 reproducible users (fixed Faker seed)
php spark serve               # http://localhost:8080
```

- `UserSeeder` empties the `users` table first, so it can be re-run. It
  refuses to run when `CI_ENVIRONMENT = production`.
- `cors.allowedOrigins` in `.env` must list the frontend's exact origin
  (default `http://localhost:5173`). `*` is rejected at startup.

## 3. Frontend

```bash
cd frontend
npm install
cp .env.example .env          # VITE_API_URL=http://localhost:8080
npm run dev                   # http://localhost:5173
```

**API base URL:** the frontend reads `VITE_API_URL` and expects the API at
**`http://localhost:8080`**, with no trailing slash and no `/index.php`. If
you change the port, update `VITE_API_URL` here and `app.baseURL` in
`backend/.env`. If the frontend runs on another origin, update
`cors.allowedOrigins`.

## 4. Tests and checks

```bash
cd backend  && composer test        # PHPUnit: 55 tests against user_management_test
cd frontend && npm test             # Vitest: zod schema mirrors the API rules
cd frontend && npm run typecheck    # tsc, strict mode
cd frontend && npm run lint         # oxlint, warnings fail
cd frontend && npm run build        # production bundle in frontend/dist
```

Backend tests:
- `tests/feature/UsersApiTest`: the HTTP contract through routes, filters
  and the database, including the five required cases.
- `tests/feature/RequestBodyTest`: broken or non-object JSON → 400 with no
  stack trace.
- `tests/integration/UserServiceTest`: every validation rule,
  unique-email-on-update, and a simulated duplicate-email race with
  `DBDebug` on and off.

## API

All bodies are JSON. Success: `{"data": ...}`. Validation error:
`{"errors": {"field": "message"}}`. Other errors: `{"error": "message"}`.

| Method | Path | Success | Errors |
|---|---|---|---|
| GET | `/users` | 200 `{"data": [user, ...]}` | — |
| GET | `/users/{id}` | 200 `{"data": user}` | 404 |
| POST | `/users` | 201 `{"data": user}` + `Location` header | 400, 422 |
| PUT | `/users/{id}` | 200 `{"data": user}` | 400, 404, 422 |
| DELETE | `/users/{id}` | 204, empty body | 404 |

**User fields**

| Field | Rule |
|---|---|
| `first_name`, `last_name` | Required, max 100. Letters from any language, spaces, apostrophes, hyphens. Must start with a letter |
| `email` | Required, valid, max 255, unique (case-insensitive; stored lowercase) |
| `gender` | Required: `male`, `female` or `other` (exact, lowercase) |
| `telephone` | Optional, max 30: digits, spaces, brackets, hyphens, optional leading `+`. Blank → `null` |
| `age` | Required whole number, 1–120 |

Other behaviour:
- **PUT is a full replacement:** every required field must be sent, and
  leaving out `telephone` clears it.
- **Ids must be canonical:** `/users/007`, `/users/0` and `/users/abc` are 404.
- **Bad bodies:** malformed JSON → 400 `Invalid JSON body`. Valid JSON that
  isn't an object → 400 `Request body must be a JSON object`.
- **Unknown routes** → 404 `{"error": "Not found"}`.

## Architecture

**Backend:** each layer has one job.

```
Routes  →  UsersController  →  UserService  →  UserModel  →  MySQL
           (HTTP only)          normalise →     (Query Builder,
                                validate with    allowedFields,
                                UserRules →      timestamps, casts)
                                persist
```

- **Controller:** reads the body (400 for bad JSON), calls the service, and
  maps exceptions to status codes in one place (`run()`):
  `UserNotFoundException` → 404, `UserValidationException` → 422.
- **Service:** trims input and lowercases the email *before* validating, so
  the rules see what will be stored. It turns a MySQL duplicate-key error
  (1062) into the same 422 as a normal duplicate, whether CI4 throws
  (`DBDebug` on) or returns `false` (production). It has no HTTP code, so a
  CLI command could reuse it.
- **`UserRules`:** the only rule set. `App\Enums\Gender` is the only list of
  genders.

**Frontend**

```
src/
├── api/client.ts             the only fetch(); every failure → ApiError {status, message, fieldErrors}
├── api/queryClient.ts        TanStack Query; never retries 4xx
├── features/users/           types, zod schema, API functions, query hooks, UserTable/UserForm/DeleteUserButton
├── components/ui/            Button, Field, Spinner, ErrorState, EmptyState, ConfirmDialog
└── pages/                    UsersListPage, UserCreatePage, UserEditPage, NotFoundPage
```

- **Routes:** `/users`, `/users/new`, `/users/:id/edit`.
- **Query keys:** `['users']` and `['users', id]`. Every mutation
  invalidates `['users']`.
- **One `UserForm` for create and edit:** react-hook-form + zod, with the
  zod schema mirroring the API rules. A 422 from the API is mapped onto the
  matching field, so "This email is already registered" appears under Email.
- **Every screen handles** loading, error (with Retry), empty and
  submitting states. Forms use `<label htmlFor>`, `aria-invalid` and
  `aria-describedby`. Delete uses an accessible native `<dialog>`, not
  `window.confirm`.

## Key decisions

| Decision | Rejected alternative | Why |
|---|---|---|
| Validation runs in the service, after normalising | Validate in the controller | `" Foo@X.COM "` must be checked as `foo@x.com`; every caller gets validation |
| Unique index on `email` **and** `is_unique` **and** 1062 handling | Validation only | Two requests can both pass `is_unique`; only the index is atomic |
| `respond()` with our own JSON shape | `fail()` / `failNotFound()` | `fail*()` wraps errors as `{status, error, messages}` |
| `gender` is `VARCHAR` + PHP enum | MySQL `ENUM` | Changing the list needs no migration |
| Tests run on MySQL | CI4's default in-memory SQLite | Same engine, index and collation as production |
| Canonical ids only | Accept `007` as 7 | One resource, one URL |
| TanStack Query | `useEffect` + `fetch` | Caching, invalidation, retries and race-safety for free |
| Native `<dialog>` | A modal library | Focus trap, Escape and inert background built in |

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

## Assumptions and known limitations

See [ASSUMPTIONS.md](ASSUMPTIONS.md) for every decision made where the spec
was silent, with its reason. The main known limitations:
- Unsupported methods (e.g. `PATCH`) return 404 rather than 405.
- CI4's own 500 responses carry no CORS headers, so a browser reports an
  unexpected server error as a CORS error.
- No authentication, pagination or search (outside the spec).
