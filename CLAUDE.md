#Production Tracker — Claude Instructions

## Critical Rules

- **NEVER** run destructive database commands (DROP, DELETE, TRUNCATE) unless I explicitly ask for it.
- **NEVER** commit anything. Leave the commit message (and, at the end of a milestone, the PR description) for me to do manually.
- **NEVER** push to any branch.

## Technology stack
- Frontend: HTML, CSS, JavaScript, jQuery, Bootstrap 5, single-page application (SPA)
- Backend: PHP 8.4 with FlightPHP (REST API), swagger-php (OpenAPI docs), PDO, MySQL 8; Composer for dependencies, PHPUnit 13 for tests
- External API: Open-Meteo (weather, no key). Never OpenWeather or any API that needs an account.
- Local setup: PHP 8.4 in C:\php\8.4 (on PATH), MySQL Server 8.0 as the Windows service MySQL80, both listening on 127.0.0.1 only. XAMPP's PHP 8.2 and MariaDB are NOT used (XAMPP's Apache only serves phpMyAdmin). PHP's HTTPS certificate list is C:\php\8.4\extras\ssl\cacert.pem (curl.cainfo and openssl.cafile in php.ini).
- Run the app from the project root: `php -S localhost:8000 server.php` (frontend /frontend/, API /backend/, Swagger /backend/public/v1/docs/).
## Folder structure
- frontend/: css/, js/, views/ (one HTML file per view), assets/
  - js/: config.js (API address, storage keys), auth.js (token + user in localStorage), rest-client.js (the only file with $.ajax), utils.js (toast, confirm, block/unblock, escape, dates), validation.js (the form rules: Validation.RULES, attach, reset), paged-list.js (the list behaviour runs, conversions and maintenance share), app.js (routes, guard, sidebar, form helpers)
  - js/controllers/: one *-controller.js per view, an object XController (init binds events once, load fetches on every visit). It reads and fills the page and asks services; it never calls RestClient and never writes an API address.
  - js/services/: one *-service.js per part of the API, an object XService. The only code that calls RestClient; it never touches the page. A new file needs a script tag in index.html, services before controllers.
- server.php (project root): router for `php -S`; .htaccess and backend/.htaccess do the same job under Apache. Only frontend/ and backend/public/ are served as files, everything else is private (404): change all three files together (PublicFilesTest).
- Dockerfile, .dockerignore (an allow-list), docker/ (apache.conf: the site, php.ini): the production image that the host builds. docker-compose.yml + .env (git-ignored, template .env.example) run it with a MySQL locally on http://localhost:8080.
- backend/: index.php (front controller), rest/ (routes/, services/, dao/), utils/, public/v1/docs/, middleware/, config/, logs/ — the course repo's layout
  - middleware/: AuthMiddleware (checks the JWT, reads role + is_active from the database), RoleMiddleware (admin-only routes), ErrorMiddleware (every exception and unknown URL ends here), RequestLogMiddleware, SecurityHeadersMiddleware (the API's answers; docker/apache.conf does it for the static files)
  - utils/: exceptions.php (HttpException and its subclasses, each carrying its HTTP status), Validator.php, Roles.php, Logger.php (info.log and error.log in backend/logs/, git-ignored, never writes passwords or tokens)
  - public/v1/docs/: Swagger UI (index.html), swagger.php (generates the OpenAPI JSON), doc_setup.php (API info + shared schemas), paths/ (one *Paths class per routes file)
  - tests/: PHPUnit tests: schema/ (database rules, sample data), dao/, services/, api/ (HTTP route tests), structure/ (where frontend code lives), utils/, fixtures/ (fake external APIs)
- database/production_tracker.sql: the whole database (schema + sample data). It DROPS and recreates production_tracker, and the test bootstrap runs it before every test run.
- docs/: AI_LOG.md, DEPLOYMENT.md (Railway: settings, steps, checklist, resetting the data), validation-rules.md, permission-matrix.md, erd.md
- Live: https://app-production-04898c9b.up.railway.app. Railway deploys every push to milestone5.
## Frontend rules
- Each view is in its own file in frontend/views/.
- Use Bootstrap 5 classes; avoid inline styles.
- Responsive design is a project requirement: every frontend change must keep the app usable on a phone (360px wide). Check the change at phone width as well as desktop before calling it done.
- View -> controller -> service -> RestClient (FrontendStructureTest checks it, with raw values in HTML strings). Only rest-client.js calls $.ajax. A page passes onError when it can show the message itself; RestClient answers a 401 with logout and the login page (onError is not called), and gives every other failure, status 0 and 403 included, to onError. Without onError it shows a toast. A form blocks the page with Utils.block() while it is sent and calls Utils.unblock() on success and in onError.
- Form rules live in Validation.RULES (jQuery Validation), not in HTML5 attributes, and match the server's: change validation.js, the service's validate() and docs/validation-rules.md together. The field names are the API's.
- Text from the API or from a user goes into the page with .text() or Utils.escape(), never as raw HTML (the backend stores names exactly as typed).
- The three long lists (runs, conversions, maintenance) use PagedList: the server filters, sorts and pages them, the answer is {data, total, page, per_page}, and they open on the last 30 days.
- app.js decides what a user is shown (guard, .admin-only), the backend decides what a user may do. Never rely on the first for security.
## Backend rules
- Requests go: route -> service -> DAO -> database.
- Only services call DAO classes. Routes never call DAO classes directly.
- All SQL uses PDO prepared statements.
- Routes return JSON with correct HTTP status codes. Routes have no try/catch: a service throws an HttpException subclass (ValidationException 400, NotFoundException 404, ExternalServiceException 503) and ErrorMiddleware (registered in index.php) answers `{"status": ..., "error": "..."}`. Anything else becomes a 500 whose details go only to the log. A broken business rule is a 400 (course rule), not a 409.
- Every route except register, login and GET / sits behind AuthMiddleware (the group in index.php). Admin-only routes add RoleMiddleware; docs/permission-matrix.md and tests/api/RoleMatrix.php list every route and who may call it, and a sweep test reads the second one, so a new route goes into RoleMatrix in the same commit.
- Operators change only rows they logged themselves (runs, conversions, maintenance records and the child rows under them): routes call the *IfOwner methods (updateIfOwner, deleteIfOwner, addForUser, addToRunIfOwner...), never the plain update/delete, and a wrong owner is a 403. An admin cannot delete, deactivate or demote their own account (400, UserService::updateAs/deleteAs).
- The long lists extend PagedService/PagedDao: filters and sort columns are allow-lists, a value that makes no sense is a 400, and getAll() throws LogicException so the page-less list cannot be called by mistake.
- One service per entity, extending BaseService; register it in index.php (`Flight::register`) and get it in routes with `Flight::xService()`. Rules go in `validate($entity, $id)`; override a CRUD method only when that operation has extra rules.
- Child resources are listed and added through the parent's URL (`POST /recipes/{id}/items`) and changed or deleted through their own id (`PUT /recipe-items/{id}`). The parent id comes from the URL, never from the body (allow-list the accepted fields), and the inherited add() throws LogicException so it cannot bypass that.
- Writes that belong together (a run, its usages and the stock change) go in `$this->dao->transaction(fn)`; BaseDao uses SAVEPOINTs when a transaction is already open, so services can nest.
- Every route is documented in public/v1/docs/paths/ in the same commit, with every status it can answer; route tests call assertDocumented() for each status they receive.
- One DAO per table, extending BaseDao. A DAO names its table and its writable columns (the whitelist); every column except id, created_at and updated_at must be in it (DaoWhitelistTest enforces this).
- A DAO never returns users.password_hash, except UserDao::getByEmail() for the login check.
- BaseDao::update() returns the number of CHANGED rows, so 0 does not mean "not found": check existence with getById() before answering 404.
- Run the tests from backend/: `php vendor/bin/phpunit`. Each DAO and service test runs in a transaction that is rolled back; fixtures come from DatabaseTestCase's create*() helpers, never from the sample data.
- Route tests (tests/api/) send real HTTP requests to a `php -S` server the tests start. Its writes are NOT rolled back, so a route test creates its own data under a unique code (e.g. ApiTestCase::createRunSetup('PR-ADD')) and never changes sample rows another test reads. That is also why phpunit.xml runs the sample-data suite (tests/schema) first.
- Tests never need the internet: external APIs are replaced by a fake server in tests/fixtures/. A test against the real API goes in `#[Group('internet')]`, which phpunit.xml excludes; run it with `php vendor/bin/phpunit --group internet`.
## Conventions
- PHP classes: PascalCase (UserService, UserDao). Files are named after the class.
- JavaScript and PHP variables: camelCase. Database tables and columns: snake_case.

## About Me

I am Faris, a second-year IT student at IBU (International Burch University) in Sarajevo.
This is my first real software project. My background:
I want to deeply understand every line of code, not copy-paste solutions.

## How to Work With Me

- When sending a message to me, always start it by calling me by my name, Faris or Farise.
- Act as a rigorous, honest mentor. Do not default to agreement.
- Point out weaknesses, bad patterns, and flawed assumptions. Explain why they are wrong.
- After writing code, explain each important line or block. Use real-life analogies for new concepts.
- If there are multiple approaches, present the tradeoffs and let me decide.
- Do not rush. If something needs 10 lines of explanation, write 10 lines.
- When making changes in a file that has `// TODO` comments, remove any that are resolved by the current changes.

## Planning Protocol (Tiered)

**Full plan** — required when my prompt contains `[PLAN]`. The plan file must contain these 6 headers before the context section:

1. WHAT is the current problem
2. HOW can I reproduce that problem so I am convinced myself it's a problem
3. WHY is it a problem
4. WHY should it be resolved
5. HOW will we solve it
6. WHAT are the tradeoffs

**Light plan** — for everything else: a 2–3 sentence approach summary before writing code. No plan file needed.

If you are unsure which tier applies, use the full plan.

## Execution Rules

- **Scope discipline:** Only change what the current task requires. If you notice an unrelated problem, bug, or improvement opportunity, do NOT fix it in this task and do NOT edit `todo.md`. List it under "Found, not fixed" in your final summary, with the file and line, so I can add it myself.
- **Checkpoints:** For any task that touches more than one layer (schema / backend / frontend), pause after completing each layer, summarize what you changed and why, and wait for me to say continue. For single-file trivial tasks, no checkpoint needed.
- **`todo.md` is tracked in git and edited only by me, manually.** Do not edit it: I decide when an item is truly resolved.

## Testing Rules

- Any task that changes behavior includes tests for that behavior as part of the task — not as a separate future task.
- **Those tests are written first.** See [Test-driven development](#test-driven-development-the-test-is-written-first) below for the loop and the few places it doesn't apply.
- Test depth is proportional to damage-if-silently-broken:
  - **Thorough:**
  - **Happy path + main failure case:** every API route.
  - **Skip:** UI components, styling, trivial reads.

### Test-driven development: the test is written first

**Write the test before the code it tests.** Not after it, not next to it — before it. The loop is:

1. Write the test for the behavior you are about to build.
2. Run it and watch it fail. Read the message: it must fail because the *behavior is missing*, not because of a typo, a bad import, or a fixture that doesn't exist. A test that fails for a setup reason has proven nothing yet.
3. Write the smallest code that makes it pass.
4. Run it again and watch it go green.
5. Clean the code up, re-running the test as you go.

Why this order and not the reverse:

- **A test written after the code is shaped by the code.** By then you have already decided how the thing works, so you write assertions that agree with what you built — including the parts you built wrong. A test written first is shaped by the *requirement*, which is the thing actually worth guarding.
- **It proves the test works, for free.** Step 2 is the red half of the [seen-failing rule](#every-new-test-must-be-seen-failing) below, obtained without sabotaging anything: the code isn't there yet, so a test that passes at step 2 is telling you it is broken or asserting nothing.
- **It tells you when to stop.** Green is the finish line. Without it, "done" is a feeling.
- **It makes you use the interface before you build it.** Anything awkward to call in a test is awkward to call from a route or a component, and this is the cheapest moment to find that out.

**For a bug fix this is not optional.** Write the test that reproduces the bug and watch it fail *before* touching the fix. A bug fix whose test was written afterwards has never demonstrated that it fixes anything — the test was written against already-corrected code and would pass with or without it.

Where it does not apply, and why:

- **Anything the testing tiers above say to skip** (UI components, styling, trivial reads) — there is no test to write first.
- **Hand-written migrations.** These can't be red-then-greened conventionally. Their equivalent is the drill run: restore a copy of the real database, apply the migration to the copy, run the verification queries, and only then touch the real one. Same discipline — prove it before it counts — with a different tool.
- **Invariants the database enforces, not the code** (a unique index, a CHECK). Writing these first still works, but the red phase requires adding or dropping the constraint on the test database rather than editing source.

If you find yourself writing code first because the test was hard to write, that is the signal, not the exception: the difficulty is telling you something about the design.

### Every new test must be seen failing

**A guard that has never failed is not a guard, it is decoration.** A test that has only ever been green proves nothing: it may assert on a value that cannot vary, sit in a file the runner never globs, be an async test missing an `await` (which passes instantly no matter what the code does), or check a condition the code is physically incapable of violating. You cannot tell which of these you have written by looking at a green run. You have to watch it go red.

Written test-first, you get this for free — step 2 above *is* the red run, and there is nothing to sabotage. This section is what to do when a test was **not** written first: one covering behavior that already exists, or one retrofitted to code already written. For **every** such test:

1. **Break the exact behavior the test guards.** Invert the comparison, delete the guard clause, return the wrong field, remove the stock decrement. Sabotage the *source*, never the test — a test edited into failing tells you nothing about the code.
2. **Run the suite and confirm that specific test goes red.** Not "some tests failed" — that one, by name.
3. **Read the failure message and check it describes the defect you planted.** A test that dies with a timeout, a `TypeError`, or "cannot read property of undefined" is failing for the *wrong reason* — its assertion is not actually wired to the behavior, and it would have stayed green for the bug you care about. Fix the test and repeat from step 2.
4. **Revert the sabotage, re-run, confirm green.**
5. **Report it.** In the final summary, for each new test: what you broke, and the exact failure message it produced. "All tests pass" is not the deliverable — the red-then-green pair is.

This is **per test, not per file.** Five new `it()` blocks in one file need five separate sabotages: one broken line usually trips only one of them, and the other four stay unproven.

Report the red run for test-first tests too — there the "what you broke" is simply "the code did not exist yet."

## Verification

At the end of every task, tell me exactly how to convince myself the changes are good and working: what to click, what URL to visit, what to check in the database, what to look for in the terminal. Do not put this in the plan — only after the work is finished.

### General

- Comments explain WHY, not WHAT. Code should be self-documenting.
- No unnecessary comments on obvious code.

## Git Workflow

- **One branch per milestone (course rule).** All work for milestone N, including `.gitignore` and `CLAUDE.md` changes, happens on the branch `milestoneN`. There are no other branches. Before making any changes, check that the current branch is the current milestone's branch. If it is not, stop and ask me before creating or switching branches.
- **Only the course reviewer merges.** The `milestoneN` → `main` PR is merged into `main` by the reviewer after approval. Never merge it. The next milestone's branch is created from `main` only after that merge. Nothing goes directly to `main`.
- **Commit convention:** `type: short description` in present tense (e.g., `fix: prevent negative stock on material usage`)
- **After changes are done:** Provide a commit message. The commit body should explain WHY the change was made — the diff already shows what.
- **PR description:** one per milestone, for the `milestoneN` → `main` PR. Write it when I ask for it at the end of the milestone, covering everything the milestone changed (concise but more detailed than the commit messages).
- **A commit message must stand on its own** and state the actual problem in its own words. It never says only "fixes Group 7 #18". If the todo entry reads "Group 7 #18: export button fires twice on double click", the commit is `fix: prevent double-click from doubling export request burst`, and the body explains why double-firing was harmful. **The todo entry is where the work came from; it is not what the work was.** In the milestone PR description (never in a commit message or the PR title) you may list `Todo item: Group N #M` lines so I can find the sources.