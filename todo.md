# Todo

Open items only. What Milestone 4 finished was removed; the decisions it made (tokens, roles,
ownership, self-protection) are in README.md, docs/permission-matrix.md and CLAUDE.md. The numbers
are the old ones, so they still match the Milestone 4 pull request description.

### Housekeeping

16. Delete `frontend/js/services/.gitkeep` when the first real file lands in that folder.
    - Milestone 5: the API calls move out of `frontend/js/pages/*-page.js` into `services/`
      (course week 11), and the page logic into `controllers/`

### Later (Milestone 5 or after)

20. Give the app its own MySQL user before deployment (Milestone 5). Sonar is still skipped.
    - backend/config/config.example.php:12 (`DB_USER` defaults to `root`, the password to empty)
21. Index `started_at` on production_runs, conversion_runs and maintenance_records.
    - Measured with 60,000 runs: a month's list 148 ms -> 2 ms, its count 29 ms -> 0.4 ms
    - The lists now open on the last 30 days, so the slow case (the first page without any filter,
      about 1.2 s, because the joins undo the index order) is no longer the normal one. The index
      itself was never added. If the unfiltered list matters later: find the ids of the page first
      and join only those.

## Milestone 5 

- **Where the structure guard lives (commit 1).** Recommended: a PHPUnit test that reads the frontend
  files, so one command checks the whole project. The alternative is a script of grep commands in
  `docs/`, like the lecture's; it cannot fail a test run.

### Milestone 5 commit plan

The Lecture column says which lecture the code comes from (course repo: campus-events-app/week-NN).

| # | Commit | Lecture | Status |
|---|---|---|---|
| 0 | docs: plan the Milestone 5 commits in todo.md | none | done |
| 1 | test: guard the frontend structure (no `<script>` or `onclick` in views, `$.ajax` only in rest-client.js, services never touch the page, controllers never call RestClient). Pages not moved yet sit in an allow-list that shrinks with every commit below and is empty after 4d | 11 | done |
| 2 | refactor: rename `js/pages/*-page.js` to `js/controllers/*-controller.js` (renames only: `XPage` -> `XController`, script tags in index.html, the map in app.js; no behaviour change) | 11 | done |
| 3a | refactor: login, register and profile ask `AuthService`; app.js's `auth/me` refresh too. Deletes `js/services/.gitkeep` (item 16) | 11 | done |
| 3b | refactor: machines and machine setup ask `MachineService` (machines, parameters, linked products) | 11 | done |
| 3c | refactor: products and materials ask `ProductService` and `MaterialService` | 11 | done |
| 3d | refactor: recipes and recipe setup ask `RecipeService` (items, products) | 11 | done |
| 3e | refactor: users ask `UserService` | 11 | done |
| 4a | refactor: runs ask `ProductionRunService`; `PagedList` and `Utils.fillFilterSelect` take a service function instead of an endpoint string, so `paged-list.js` and `utils.js` stop calling RestClient | 11 | done |
| 4b | refactor: conversions ask `ConversionRunService` | 11 | done |
| 4c | refactor: maintenance asks `MaintenanceService` | 11 | done |
| 4d | refactor: the dashboard asks `MaterialService`, `ProductionRunService` and `WeatherService`; the allow-list of commit 1 is empty, so the structure test is now strict | 11 | done |
| 5 | fix: server-side gaps found in Milestone 4: a non-text `full_name` is rejected (400, not a warning), a password with a NUL byte or longer than 72 bytes is rejected (400, not a 500 or a silent cut). Tests first, with `Validator` helpers where they fit | 12 | done |
| 6 | feat: security headers middleware (`nosniff`, `X-Frame-Options`, `Referrer-Policy`, `Cache-Control: no-store` on API answers), documented in README | 12 | done |
| 7 | fix: client rules match server rules. First `docs/validation-rules.md` (every form field: the HTML5 rule and the `Validator`/schema rule next to each other, like permission-matrix.md), then the fields the table shows without `required`, `maxlength`, `min`/`max` or a message. Checked at 360px | 12 | done |
| 8 | test: XSS check. A name with HTML (`<img src=x onerror=...>`) in every field that is shown back (machines, products, materials, recipes, users, notes, toasts, dialogs), headless browser, fix any `.html(` that leaks | 12 | done |
| 9 | feat: the app's own MySQL user (item 20): `database/create-app-user.sql` with only the privileges the backend needs, `config.example.php` and README say not to use root | 13 | done |
| 10 | feat: deployment files for the chosen host (A or B: Dockerfile on PHP 8.4 with Apache + mod_rewrite + the Authorization rule + `Europe/Sarajevo`, docker-compose.yml, `.env.example`, `.dockerignore`, a root page that opens `frontend/`; C: the upload steps) | 13 | done |
| 11 | docs: DEPLOYMENT.md (steps for the host, the hosted-database import, the after-deploy checklist) and the fixes the first deployment dry run shows (Swagger server URL, writable `backend/logs`, `composer install --no-dev` still serves Swagger) | 13 | done |
| 12 | no commit: deploy, then walk the checklist on the live link: log in as each test account, create and delete a run, Swagger loads, the weather card works from the server, `info.log` gets lines, HTTPS | 13 | |
| 13 | docs: README (live link, Swagger link, test accounts, deployment section, frontend structure and Known limits updated), CLAUDE.md (folder structure and Frontend rules say services/controllers, not pages), `todo.md` cleaned by you | none | |
| 14 | docs: AI_LOG Milestone 5 section (at least 2 cases where the AI was wrong), then the PR description | none | last |