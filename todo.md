# Todo

Line numbers are exact for commit 0957df5 (main, after the Milestone 3 merge). They move as
Milestone 4 edits those files, so search for the quoted text if a line no longer matches.
Every entry points at the place in the code, README or Swagger that shows the problem. No
`// TODO` comments were added to the code.

## Milestone 4 decisions

- Stale tokens: Option B. `AuthMiddleware` reads `is_active` and `role` from the database on
  every request instead of trusting the token's claims. One extra query, but a deactivated
  user or a changed role takes effect at once. (Departs from the lecture, which is stateless.)
- Role matrix (decided after lecture 8): admins write everything. Operators read everything and write only
  runs, conversions and maintenance records (with their child rows). Machines, products, materials, recipes
  (with their children) and users are admin-only for writes.
- Ownership: an operator edits and deletes only their OWN runs, conversions and maintenance records and the
  child rows under them (parameter values, material usages); an admin may change any. Someone else's record
  answers 403. The user is a required argument of the ownership check, never `null`.
- An admin cannot lose power by their own hand: no deleting, deactivating or demoting yourself (400).
- `GET /weather` is protected: the dashboard shows only after login.

## Debt

### Authentication and logging (lecture 7)

3. Errors go to PHP's `error_log()`, not to `backend/logs/error.log`.
   - README.md:164-165 ("the details go only to the server log")

### Frontend that does not match the database (the "step C" moved to M4)

8. The run pages still have energy-meter (kWh) fields. The schema dropped energy.
   - frontend/views/run-new.html:149-163 (`runNewEnergyStart`, `runNewEnergyEnd`)
   - frontend/views/run-detail.html:116-125 (`runDetailEnergyStart`, `runDetailEnergyEnd`)
9. The run pages lack fields the schema has: warm-up start, stable time, net and gross weight
   per unit (production_runs columns).
   - database/production_tracker.sql:138 (`warmup_started_at`), :140 (`stable_at`), :143-144 (net/gross weight)
   - database/production_tracker.sql:155-161 (the CHECKs: warm-up before start, stable between start and end, gross >= net)
   - to add to: frontend/views/run-new.html (Basics fieldset starts at :19, Output fieldset at :131) and frontend/views/run-detail.html
10. The products page has no length field. `products.length_m` exists in the schema and in the DAO.
    - database/production_tracker.sql:69 (`length_m`), :75 (CHECK)
    - backend/rest/dao/ProductDao.php:9 (writable columns)
    - frontend/views/products.html:84-122 (the modal has width, thickness and unit, but no length)
11. The pages do not enforce what the database requires for times (`ended_at > started_at`).
    The earlier audit said "equal times are allowed" for runs too. That is only true for
    maintenance; runs and conversions have no start/end check at all.
    - Maintenance (equal times pass, because `checkFieldOrder` only rejects `later < earlier`):
      frontend/views/maintenance-new.html:32, :37; frontend/views/maintenance-detail.html:43, :48; frontend/js/app.js:204-215 (the `<` comparison)
    - Runs and conversions (separate date + `type="time"` fields, no `data-not-before`):
      frontend/views/run-new.html:23, :28, :33; frontend/views/run-detail.html:45, :50, :55;
      frontend/views/conversion-new.html:16, :21, :26; frontend/views/conversion-detail.html:45, :50, :55
    - Database rules: database/production_tracker.sql:153 (runs), :203 (conversions), :231 (maintenance)
    - Open question for Faris: a shift that crosses midnight (22:00 to 06:00) has an end time
      "before" its start time on a single date field. Decide how the form expresses it.
12. All 21 views hold sample data written into the HTML, and `frontend/js/services/` is empty.
    - frontend/views/ (21 files); frontend/js/app.js is the only script; frontend/js/services/.gitkeep
13. The dashboard weather card shows sample values; the real call takes about 2.6 s, so the
    card must load on its own request (the rest of the dashboard must not wait for it).
    - frontend/views/dashboard.html:76-77 (the comment "Sample values until Milestone 4 ..." and `#weatherCard`)
    - backend/rest/services/WeatherService.php:140 (`curl_exec`, the slow call)
    - README.md:201 ("The card in the frontend still shows sample values")
14. The dashboard low-stock card is sample data and no endpoint feeds it.
    - frontend/views/dashboard.html:36-38 (`#lowStockCard`)
    - frontend/views/materials.html:152-155 (`min_stock_qty` is optional; NULL means "no warning")

### List endpoints

15. The list routes have no filters, paging or sorting, but the pages already show filter forms.
    - Routes: backend/rest/routes/ProductionRunRoutes.php:3, ConversionRunRoutes.php:3,
      MaintenanceRecordRoutes.php:2, MaterialRoutes.php:2, UserRoutes.php:6
    - Fixed `ORDER BY` in the DAOs: backend/rest/dao/ProductionRunDao.php:31, ConversionRunDao.php:31,
      MaintenanceRecordDao.php:21, UserDao.php:16; `getAll()` at backend/rest/dao/BaseDao.php:127
    - Filter forms waiting for it: frontend/views/runs.html:11-40 (from, to, machine, product, search notes),
      frontend/views/conversions.html:11-28 (from, to, output product), frontend/views/maintenance.html:11-28 (machine, type)
    - No route reads the query string yet (`request()->query` appears nowhere in backend/rest/routes/)

### Housekeeping

16. Delete these `.gitkeep` files when the first real file lands in the folder.
    - frontend/js/services/.gitkeep (first real file: the API client)
17. README.md still describes Milestone 3 and needs a 401/403 section.
    - README.md:3-8 (status says "Milestone 3"), :49 ("JWT (Milestone 4)"), :166 ("`401` and `403` come with login in Milestone 4")
    - README.md:181-182 (the `user_id` note, see 1), :199-201 (weather leftovers), :263-267 (the "Coming in later milestones" table)
    - Test accounts per role already exist at README.md:124-128, so this part of the earlier audit was wrong
18. docs/AI_LOG.md needs a Milestone 4 section with at least 2 cases where the AI was wrong.
    - docs/AI_LOG.md:529 is the last line; the Milestone 3 section starts at :412 ("Where the AI was wrong" at :497)
    - Already known from this milestone's planning: the audit that said runs allow equal start/end times (see 11) and that README lacks test accounts (see 17)
19. CLAUDE.md needs updating when the architecture changes.
    - CLAUDE.md:19 (folder list: `middleware/`), :20 (`utils/`: add the Logger), :33 (error handler "in index.php")

### Later (not Milestone 4)

20. Give the app its own MySQL user before deployment (Milestone 5). Sonar is still skipped.
    - backend/config/config.example.php (database user and password placeholders)
21. Index started_at on production_runs, conversion_runs and maintenance_records.
    - Measured with 60,000 runs: a month's list 148 ms -> 2 ms, its count 29 ms -> 0.4 ms
    - The first page without a filter stays slow (about 1.2 s): the joins undo the index order.
      Give the lists a default date range, or find the ids of the page first and join only those.

## Milestone 4 commit plan

The Lecture column says which lecture the code comes from (course repo: campus-events-app/week-NN).

| # | Commit | Lecture | Status |
|---|---|---|---|
| 0 | docs: log the Milestone 4 debt in todo.md | none | done |
| 1 | feat: add the Logger (info/error, creates backend/logs/, never logs passwords) | 7 | done |
| 2 | feat: add the error middleware (items 3, 5) | 7 | done |
| 3 | feat: add request logging (item 4) | 7 | done |
| 4 | feat: log external API calls (item 4) | 7 | done |
| 5 | feat: register, login, JWT, GET /auth/me (items 2, 7) | 7 | done |
| 6a | feat: protect the API with AuthMiddleware (stale-token decision: Option B; item 6, the .htaccess header rule) | 7 | done |
| 6b | docs: document 401 and the Authorize button in Swagger | 6, 7 | done |
| 7 | refactor: take the user from the token (item 1) | 8 (step 5, done early) | done |
| 8a | feat: RoleMiddleware and the role matrix (matrix in docs/, one place that a sweep test reads, admin-only writes, 403 in Swagger) | 8 | done |
| 8b | feat: ownership and self-protection (operators change only their own runs, conversions, maintenance records and the child rows under them; an admin cannot delete, deactivate or demote themselves) | 8 | done |
| 8c | fix: log successful registrations | 7 | done |
| 8d | feat: users change their own name and password (PUT /auth/me for the name only, PUT /auth/me/password needs the current password) | 8 (identity from the token) | done |
| 9 | feat: list filters, paging and sorting (item 15) | none (own design) | done |
| 10 | feat: low-stock and role-aware dashboard endpoints (item 14) | 8 (the role-aware part) | done |
| 11 | fix: sync the pages with the schema (items 8-11, checked at 360px) | none | done |
| 12 | feat: API client in js/services/, token storage, 401 to login, 403 message, login/register/logout connected (items 12, 16) | 10 | waits for lecture 10 (its code is already in the course repo) |
| 13 | feat: master data pages connected (machines, products, materials, recipes, users), buttons by role | 10 | |
| 14 | feat: runs, conversions and maintenance connected | 10 | |
| 15 | feat: dashboard, weather card and profile connected (items 13, 14) | 10 | |
| 16 | fix: end-to-end click-through, no static data left, checked at 360px | 10 | |
| 17 | docs: README, AI_LOG, CLAUDE.md, then the PR description (items 17-19) | none | last |
