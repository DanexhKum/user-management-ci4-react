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

## API behaviour

| # | Assumption | Reason |
|---|---|---|
| 1 | `UserService` normalises input and then validates it; the controller only maps the result to HTTP. | Normalising first means `" Foo@X.COM "` is checked as `foo@x.com`, so a stray space doesn't fail `valid_email` and `is_unique` compares the stored form. A CLI command or job reusing the service gets the same validation for free. |
| 2 | Input is trimmed and the email lowercased; gender is **case-sensitive** (`"Male"` → 422). | Emails are case-insensitive in practice; gender values are an exact contract and the frontend sends them from a dropdown. |
| 3 | Fields outside the spec (`id`, timestamps, unknown keys) are silently ignored. | Clients can send back a whole user object from a GET without error, and `id` can never be overwritten. |
| 4 | Names allow letters from any language, accents, spaces, apostrophes and hyphens, and must start with a letter (max 100). | Real names such as `O'Keefe`, `Mary-Jane` and `José`. |
| 5 | Telephone: optional leading `+`, then 6–29 digits, spaces, brackets or hyphens (max 30). Blank becomes `NULL`. | Accepts common international formats without pretending to verify a number. |
| 6 | Age accepts a JSON integer or a digit string (`34` or `"34"`) between 1 and 120; decimals are rejected. | Tolerates form-encoded clients while keeping the stored value a whole number. |
| 7 | PUT on an unknown id returns 404 even if the body is invalid. | The resource doesn't exist, so its body is irrelevant. |
| 8 | PUT without `telephone` clears the stored number. | PUT is a full replacement; omitting an optional field means "no value". |
| 9 | A duplicate-key error from the database (MySQL 1062) is reported as a 422 on `email`, whether DBDebug is on (exception) or off (false return). | Two requests can both pass `is_unique` before either inserts; the client must get the same answer as for an ordinary duplicate, not a 500. |
| 10 | A user id in the URL must be canonical (`^[1-9][0-9]*$`): `/users/7` works, but `/users/007`, `/users/0`, `/users/-1` and `/users/abc` all return the JSON 404 `{"error": "User not found"}`. | One resource, one URL: accepting `007` as an alias of `7` would give the same user several addresses (caching and logs disagree). The route uses `(:segment)` instead of `(:num)` so that invalid ids reach the controller and get our JSON 404, not CI4's HTML "no route" page. |
| 11 | `POST /users` returns `201` with the created user and a `Location: <baseURL>/users/{id}` header. | REST convention: the client learns where the new resource lives without building the URL itself. Built with `base_url()`, because `site_url()` would add `index.php`. |
| 12 | No CSRF filter, because the API has no cookie/session auth; if session-cookie auth is added (see Q5), enable CI4's CSRF filter with the token in an `X-CSRF-TOKEN` header. | CSRF abuses cookies the browser sends automatically; a request without ambient credentials has nothing to forge. |
| 13 | A malformed JSON body returns `400 {"error": "Invalid JSON body"}`; valid JSON that isn't an object (`[1,2]`, `[]`, `"hi"`, `123`, `null`, empty body) returns `400 {"error": "Request body must be a JSON object"}`. A syntactically valid object with bad fields is still a 422. | 400 means "I can't read your request", 422 means "I read it, the data is wrong". Answering in the controller also keeps these requests away from CI4's error handler, whose development output exposes `.env` values. Malformed JSON on `PUT /users/999` is a 400, not a 404: the request can't be read at all. |
| 14 | CORS allows only the exact origins in `cors.allowedOrigins` (`.env`, comma-separated; `*` is rejected at startup), methods GET/POST/PUT/DELETE, headers `Content-Type`/`Accept`, exposes `Location`, no credentials. | Each environment names its own frontend. With one allowed origin, CI4 always sends that fixed origin; the browser blocks any page from another origin. |
| 15 | Unknown routes return `404 {"error": "Not found"}` (JSON) via `set404Override`; an unknown user id keeps `{"error": "User not found"}`. | API clients always get JSON, and no 404 ever produces a development stack trace. |

## Known limitations

| # | Limitation | Why accepted |
|---|---|---|
| 1 | Unsupported methods (e.g. `PATCH /users/1`) return 404, not the more correct `405 Method Not Allowed`. | CI4's router doesn't distinguish "no route for this method" from "no route at all". Out of scope for this test. |
| 2 | CI4's own 500 responses carry no CORS headers, so in a browser an unexpected server error shows as a CORS error rather than a 500. | The CORS filter's `after()` doesn't run when the error handler takes over. The status is still visible in the Network tab and the error in `writable/logs`. |
