# Production Tracker

> **Status: Milestone 5.** The application is online and works from the page to the database. Every page
> of the single-page application loads and saves its data through the REST API. Users log in
> with a JWT, and the API enforces the roles: admins manage everything, operators log
> production runs, conversions and maintenance and change only their own. The API also
> filters, sorts and pages the long lists, and logs requests and errors to files. The weather
> on the dashboard comes from the external Open-Meteo API.

**Live application:** <https://app-production-04898c9b.up.railway.app> (log in with a
[test account](#roles-and-test-accounts))

**API documentation (Swagger):** <https://app-production-04898c9b.up.railway.app/backend/public/v1/docs/>

The first visit after a quiet period can take a few seconds, because the free hosting puts idle
services to sleep.

## Project description

Production Tracker is a web application for a small family business. It replaces
paper notes with one place where every finished job is recorded and can be looked up
later:

- **Production runs:** which machine made which product, with which recipe,
  the machine parameters used, the materials consumed, the output and the scrap.
- **Conversions:** which product was turned into which product (for example
  film into bags), on which machine and with which parameters, with input and output
  quantities.
- **Maintenance log:** preventive and corrective work done on each machine.
- **Material stock:** current stock of every raw material, with a low-stock warning on
  the dashboard when a material drops to its minimum. Production runs use stock up;
  deliveries are added on the Materials page.
- **Master data:** machines, products, materials and recipes, managed by an admin.

Jobs are logged after they are finished, mostly from a PC. The interface is in English
and works on phones as well as desktops.

It is a single-page application (SPA) with a REST backend, built for the IT 2001 Web
Programming course at International Burch University.

### Background

This is a rewrite, for the course's technology stack, of my earlier app
([Production-Tracking-App](https://github.com/farisomanovic/Production-Tracking-App),
React, Express and PostgreSQL). No code was carried over; the old app was used for
domain knowledge and for lessons about what to do differently.

### Technology stack

| Layer | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript, jQuery 3.7, Bootstrap 5.2 ([SB Admin](https://startbootstrap.com/template/sb-admin) template), Font Awesome, [spapp](https://github.com/amiletti/spapp) (SPA routing, slightly modified), [jQuery Validation](https://jqueryvalidation.org/) 1.21, [BlockUI](https://github.com/malsup/blockui) 2.70 |
| Backend | PHP 8.4, FlightPHP (REST API), PDO, Composer |
| API documentation | OpenAPI 3 generated with swagger-php, shown with Swagger UI |
| External API | [Open-Meteo](https://open-meteo.com/) (weather) |
| Database | MySQL 8 (9.7 on the server) |
| Authentication | JWT (HS256, valid for 24 hours), passwords hashed with bcrypt |
| Tests | PHPUnit 13 |
| Hosting | [Railway](https://railway.com), from a Docker image (Apache) |

All frontend libraries are stored in `frontend/assets/lib/`, so the app runs without
internet access.

## Pages

| Area | Pages |
|---|---|
| Start | Dashboard (quick actions, low-stock materials, your last run, weather) |
| Production | Runs, New run (four-step form with a recipe calculator), Run details; Conversions, New conversion, Conversion details |
| Maintenance | Maintenance log, New maintenance, Maintenance details |
| Master data (admin) | Machines, Machine setup (linked products and parameters), Products, Materials (with "Add delivery"), Recipes, Recipe setup (materials and their shares) |
| Administration (admin) | Users |
| Account | Login, Register, Profile |
| Other | Page not found |

Details and setup pages carry the record in the address, for example
`#run-detail?id=17`, so refreshing, the back button and bookmarks keep the same record.
A details page opens locked; Edit unlocks it, and Cancel returns to the saved values.

The lists of runs, conversions and maintenance records open on the last 30 days, are filtered
and sorted by the server and show 20 rows per page. Admin pages are hidden from operators and
the app sends an operator who types such an address back to the dashboard; the API refuses
the request anyway. See [How the frontend works](#how-the-frontend-works).

## Entities and relationships

The database is created by [database/production_tracker.sql](database/production_tracker.sql).
The full diagram, with every column, is in [docs/erd.md](docs/erd.md) (also as
[SVG](docs/erd.svg) and [PNG](docs/erd.png)).

| Entity (table) | What it stores |
|---|---|
| `users` | Everyone who logs in. Each user has one role: `admin` or `operator`. |
| `machines` | Extruders and bag-making machines. `machine_type` is `extrusion` or `conversion`. |
| `machine_parameters` | The settings recorded for a machine (name, unit), e.g. temperatures or speeds. |
| `products` | What the factory makes: film and bags, with dimensions and unit. |
| `machine_products` | Which products a machine works with. `role` is `input` or `output`. |
| `materials` | Raw materials with current stock and an optional minimum stock. |
| `recipes` and `recipe_items` | A recipe is a mix of materials; each item is one material and its percentage. |
| `recipe_products` | Which recipes a product can be made with, and which one is its default. |
| `production_runs` | One finished extrusion job, with its times, output, scrap and weights per unit. |
| `run_parameter_values` | The value of each machine parameter during a production run. |
| `material_usages` | How much of each material a production run consumed. |
| `conversion_runs` | One finished bag-making job. |
| `conversion_run_parameter_values` | The value of each machine parameter during a conversion run. |
| `maintenance_records` | One maintenance job on a machine. |

Relationships:

- A **machine** has many **machine parameters**, and is linked to many **products**
  through **machine products** (many-to-many, with an input/output role).
- A **recipe** has many **recipe items**; each item belongs to one **material**
  (recipes and materials are many-to-many). Recipes and **products** are also
  many-to-many, through **recipe products**.
- A **production run** belongs to one **user**, **machine**, **product** and **recipe**.
  It has many **run parameter values** (one per machine parameter) and many **material
  usages** (one per material).
- A **conversion run** belongs to one **user** and one **conversion machine**, and
  references two **products**: the input and the output. It has many **conversion run
  parameter values**. Scrap is not stored; it is input weight minus output weight.
- A **maintenance record** belongs to one **machine** and one **user**.
- Machines, products, materials, recipes and users are deactivated rather than deleted,
  so old runs keep pointing at what they used.
- A material whose `min_stock_qty` is empty never shows a low-stock warning.
- Every material answer carries a calculated `stock_status`: `none` (no minimum), `out`
  (nothing left), `low` (at or below the minimum) or `ok`. The materials page and the
  dashboard's low-stock list use the same rule.
- Every recipe answer carries three calculated fields: `item_count` (its materials),
  `total_percentage` (what their shares add up to, as `"100.00"`) and `is_complete` (1 when
  the total is exactly 100, the condition for using the recipe in a run). The recipe pages
  show them instead of working them out.

## Roles and test accounts

| Role | Can do |
|---|---|
| **Admin** | Everything: manage machines, products, materials, recipes and users, plus everything an operator can do. |
| **Operator** | Log production runs, conversions and maintenance; view all runs, conversions and maintenance records, including other operators' (they are often needed as a reference); see recipes (including material percentages, needed for mixing), the low-stock warnings and the weather. |

An operator who calls an admin-only route gets `403`: that is every write to machines, products,
materials (deliveries included), recipes and users, and also reading the users. An operator changes
or deletes only the runs, conversions and maintenance records they logged themselves (and the values
and material usages under them): the row of somebody else answers `403`, while an admin may change
any row. An admin cannot delete, deactivate or demote their own account (`400`). Every user changes
their own name and, by giving the current one, their own password; email and role are changed by an
admin. The route-by-route table is in [docs/permission-matrix.md](docs/permission-matrix.md).

Registering creates an active operator; the first admin account is created by the
database script.

How login works:

- `POST /auth/login` (and `POST /auth/register`, which logs the new user in at once) answers
  `{"user": ..., "token": ...}`. Every other request sends the token as
  `Authorization: Bearer <token>`; in Swagger UI the *Authorize* button does that.
- The token holds only the user's id and its expiry (24 hours, `JWT_EXPIRATION`). The role and
  the active flag are read from the database on every request, so deactivating a user or
  changing a role takes effect at once, even for a token that has not expired.
- The browser keeps the token and the user in `localStorage` and sends the user to the login
  page on a `401`. Logout only removes them: the token itself stays valid until it expires.
  The same is true after a password change; old tokens are not revoked (a possible later
  improvement is a version number in the user row and in the token).
- The login and the register request are the only public ones, apart from `GET /`.

Test accounts (created by `database/production_tracker.sql`):

| Email | Password | Role | Note |
|---|---|---|---|
| `admin@example.com` | `admin123` | Admin | |
| `operator@example.com` | `operator456` | Operator | |
| `former@example.com` | `former789` | Operator | Deactivated: logging in is refused, but the runs logged with this account stay visible. |

## REST API

The backend is a REST API built with FlightPHP: 77 endpoints that create, read, update and
delete the data of all 15 tables, plus login, the own account and the weather.

**Documentation:** Swagger UI, [online](https://app-production-04898c9b.up.railway.app/backend/public/v1/docs/)
or at <http://localhost:8000/backend/public/v1/docs/> once the project runs locally (see
[Running the project locally](#running-the-project-locally)).
Every endpoint shows its request body, its possible answers and examples, and *Try it out*
sends real requests.

| Resource | Endpoints |
|---|---|
| Login and own account | `POST /auth/register` · `POST /auth/login` · `GET, PUT /auth/me` · `PUT /auth/me/password` |
| Users | `GET, POST /users` · `GET, PUT, DELETE /users/{id}` · `GET /operators` (names for the operator filter) |
| Machines | `GET, POST /machines` · `GET, PUT, DELETE /machines/{id}` |
| Machine parameters | `GET, POST /machines/{id}/parameters` · `GET, PUT, DELETE /machine-parameters/{id}` |
| Machine products | `GET, POST /machines/{id}/products` · `DELETE /machine-products/{id}` |
| Products | `GET, POST /products` · `GET, PUT, DELETE /products/{id}` |
| Materials | `GET, POST /materials` · `GET /materials/low-stock` · `GET, PUT, DELETE /materials/{id}` · `PUT /materials/{id}/delivery` |
| Recipes | `GET, POST /recipes` · `GET, PUT, DELETE /recipes/{id}` |
| Recipe items | `GET, POST /recipes/{id}/items` · `PUT, DELETE /recipe-items/{id}` |
| Recipe products | `GET, POST /recipes/{id}/products` · `PUT, DELETE /recipe-products/{id}` |
| Production runs | `GET, POST /production-runs` · `GET, PUT, DELETE /production-runs/{id}` |
| Run parameter values | `GET, POST /production-runs/{id}/parameter-values` · `PUT, DELETE /run-parameter-values/{id}` |
| Material usages | `GET, POST /production-runs/{id}/material-usages` · `PUT, DELETE /material-usages/{id}` |
| Conversion runs | `GET, POST /conversion-runs` · `GET, PUT, DELETE /conversion-runs/{id}` |
| Conversion parameter values | `GET, POST /conversion-runs/{id}/parameter-values` · `PUT, DELETE /conversion-run-parameter-values/{id}` |
| Maintenance records | `GET, POST /maintenance-records` · `GET, PUT, DELETE /maintenance-records/{id}` |
| Weather | `GET /weather` |

How the API behaves:

- Requests and answers are JSON. A successful create answers `201`, every other success `200`.
- Every error has the same shape, for example
  `{"status": 400, "error": "The selected machine is not an extrusion machine."}`:
  `400` for invalid input or a broken business rule, `404` for an unknown id or address,
  `500` for an unexpected server error (the details go only to the server log), `503` when
  the weather service is unavailable, `401` when the token is missing, invalid or expired (or
  the account was deactivated), `403` when the role of the logged-in user may not call the
  endpoint or the row belongs to another operator (see [Roles and test accounts](#roles-and-test-accounts)).
- The lists that grow forever (production runs, conversion runs, maintenance records) are answered
  page by page: `{"data": [...], "total": 137, "page": 1, "per_page": 20}`, where `total` counts the
  matching rows of all pages. `page` and `per_page` (at most 100) choose the page, `sort` and
  `direction` (`asc`, `desc`) the order; the newest come first. All three are filtered by `from`
  and `to` (days, both included, compared with the start), `machine_id` and `user_id`; runs also by
  `product_id` and `search` (text in the notes), conversions by `output_product_id`, maintenance by
  `maintenance_type`. A value that makes no sense answers `400`. Every other list is a plain array.
- Times can be sent as `2026-11-02T06:00` (what a `datetime-local` field sends) or as
  `2026-11-02 06:00:00`; answers always use the second form. Decimal amounts are returned as
  strings with fixed decimals (`"500.000"`), so no precision is lost on the way.
- The services enforce the rules the database cannot check, listed in
  [docs/erd.md](docs/erd.md#rules-the-database-cannot-check): for example, a run's product
  must be an output of its machine, its recipe must be linked to that product and add up to
  100 %, and every active parameter of the machine needs a value.
- A production run is created with one request that includes its parameter values and
  material usages. Everything is saved in one transaction together with the stock
  decrease: if any part is refused (for example, not enough stock), nothing is saved.
  Editing a usage moves the stock by the difference; deleting a run puts its material back.
- Master data that runs still use cannot be deleted (answer `400`); it is deactivated
  instead. Deactivated machines, products, recipes, materials and users cannot be used for
  new runs and conversions, but old records that use them stay editable.
- A run, conversion or maintenance record is logged for the user in the login token. A
  `user_id` in the request body is ignored, and the user of a saved record cannot be changed.
- Two log files are written to `backend/logs/` (created on first use, ignored by Git):
  `info.log` has every request, successful logins and registrations and every call to
  Open-Meteo; `error.log` has failed logins, every `401`, `403`, `500` and `503`, and every
  address that does not exist. Each line says which user did it. Passwords and tokens are
  never written. A client never sees more than the short message; the details of a `500` are
  only in `error.log`.
- Every answer of the API, errors included, carries four security headers
  (`SecurityHeadersMiddleware`): `X-Content-Type-Options: nosniff` (the browser does not guess
  the content type), `X-Frame-Options: DENY` (no other site can show it in a frame),
  `Referrer-Policy: no-referrer` (our addresses are not passed on) and `Cache-Control: no-store`
  (personal data is not cached). The pages in `frontend/` and Swagger UI are sent by the web
  server itself; in the Docker image, `docker/apache.conf` gives them the first three.

## External API

**[Open-Meteo](https://open-meteo.com/)** (free for non-commercial use, no account or API
key): the current weather and the forecast for the next hours at the factory, for a card on
the dashboard. A thunderstorm is a reason not to start a production run, so `GET /weather`
also says whether one is expected at any time in the next 12 hours.

- The backend calls Open-Meteo, never the browser. The API address and the factory's
  location are settings (`WEATHER_*`) in `backend/config/config.php`. Open-Meteo needs no
  key, so there is no secret to store.
- The request times out after 3 seconds to connect and 5 seconds in total. If Open-Meteo is
  unreachable, too slow or answers with an error, the server logs the reason and
  `GET /weather` answers `503` with a short message; every other endpoint keeps working.
- Weather data by [Open-Meteo.com](https://open-meteo.com/), licensed under
  [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/); the dashboard card credits it.
- Milestone 1 planned OpenWeather. It was replaced by Open-Meteo in Milestone 3 because
  OpenWeather requires an account.
- The dashboard card asks `GET /weather` on its own request, so a slow Open-Meteo never holds
  up the other cards. The browser keeps the answer for 10 minutes. When the endpoint answers
  `503`, the card says so quietly; a forecast thunderstorm shows a warning in the card.
- Open-Meteo answered in about 3 seconds on some days. PHP's built-in server (`php -S`) handles
  one request at a time, so while it waits for the weather nothing else is answered. The
  deployed application runs on Apache, which does not have this problem.

## Running the project locally

### Requirements

- PHP 8.4 with the `pdo_mysql`, `mbstring`, `openssl`, `curl` and `zip` extensions enabled
- MySQL 8
- [Composer](https://getcomposer.org/)
- For the weather, PHP must be able to check HTTPS certificates. Linux and macOS usually can
  already. On Windows, PHP has no certificate list of its own: download
  [cacert.pem](https://curl.se/ca/cacert.pem) (for example to `C:\php\8.4\extras\ssl\`)
  and point `curl.cainfo` and `openssl.cafile` in `php.ini` to it. Without it, `GET /weather`
  always answers `503` and the server log mentions an SSL certificate.

### Database and backend

1. **Create the database** by importing the script:
   ```
   mysql -u root -p < database/production_tracker.sql
   ```
   (or open the file in MySQL Workbench or DataGrip and run it). The script drops and
   recreates the whole `production_tracker` database, so never keep data you need in it.
2. **Create the configuration file:** copy `backend/config/config.example.php` to
   `backend/config/config.php` and enter your MySQL user and password and a new `JWT_SECRET`
   (a long random string, at least 32 characters; anybody who knows it can sign tokens for
   any user). The weather settings can stay as they are. `config.php` is ignored by Git
   because it holds secrets.
3. **Install the backend dependencies:**
   ```
   cd backend
   composer install
   ```
4. **Run the tests** (from `backend/`):
   ```
   php vendor/bin/phpunit
   ```
   Before every run the tests rebuild `production_tracker` from the script, so every run
   starts from the same sample data. The API tests start their own PHP servers and a fake
   weather service, so no server has to be running and no internet is needed. The one test
   that calls the real Open-Meteo runs only on request:
   ```
   php vendor/bin/phpunit --group internet
   ```
5. **Start the server** from the project folder (not `backend/`):
   ```
   php -S localhost:8000 server.php
   ```

| Address | What |
|---|---|
| <http://localhost:8000/frontend/> | The app (<http://localhost:8000> redirects there) |
| <http://localhost:8000/backend/> | The REST API, for example <http://localhost:8000/backend/machines> |
| <http://localhost:8000/backend/public/v1/docs/> | Swagger UI |

With Apache (XAMPP), `.htaccess` and `backend/.htaccess` do the job of `server.php`. The second
one also passes the `Authorization` header on to PHP, which Apache otherwise drops.

Only `frontend/` and `backend/public/` can be downloaded. Everything else in the project folder
(logs, configuration, the database script, `.git`) answers 404, with both servers.

Log in with one of the [test accounts](#roles-and-test-accounts) (`admin@example.com` sees
everything; `operator@example.com` has no admin pages). The test run rebuilds the database,
so any data you entered is gone after `php vendor/bin/phpunit`.

### With Docker instead

Docker Desktop is enough: no PHP, Composer or MySQL has to be installed. Copy `.env.example` to
`.env`, put your own values in it, then run from the project folder:

```
docker compose up -d --build
```

The app is at <http://localhost:8080>, with a MySQL of its own that is filled from
`database/production_tracker.sql` on the first start. `docker compose down` stops both and keeps
the data; `docker compose down -v` deletes the data too. The tests are not in the image, so they
still need the local setup above.

### Frontend

The pages are loaded with AJAX, so opening `frontend/index.html` straight from disk
(`file://`) does not work; the `frontend` folder has to be served over HTTP. The server from
step 5 does that. VS Code's **Live Server** extension also works for the pages (go to
`/frontend/`), but it does not run the API.

## Deployment

The application runs on Railway: a service built from the `Dockerfile` and a MySQL service next to
it. The steps, the settings, the checklist after a deployment and what to do when something is
wrong are in [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## How the frontend works

The frontend is split into model, view and controller:

```
view (HTML)  <->  controller  ->  service  ->  RestClient  ->  REST API
```

- **View:** `frontend/views/`, one plain HTML file per page without any script, loaded on first
  use by spapp.
- **Controller:** `js/controllers/*-controller.js`, one per page. It reads the form, asks a
  service and shows the answer. `init` binds the page's events once; `load` fetches the data on
  every visit. A controller never knows an address of the API.
- **Service:** `js/services/*-service.js`, one per part of the API (for example `MachineService`
  with `getAll`, `create`, `update`, `remove`). Services are the only code that calls the
  backend, through `RestClient`, and they never touch the page.

A PHPUnit test (`backend/tests/structure/FrontendStructureTest.php`) reads the files and fails
when code lands in the wrong place, or when a value goes into HTML without being escaped.

The rest of `frontend/js/` is shared by all pages:

| File | Job |
|---|---|
| `config.js` | The API address (worked out from the address of the page, so it needs no editing after deployment) and the keys under which the token and the user are stored |
| `auth.js` | Keeps the token and the logged-in user in `localStorage`; says whether somebody is logged in (the token's expiry has not passed) and whether they are an admin |
| `rest-client.js` | The only place that calls `$.ajax`: adds the base address and the `Authorization` header and handles the errors |
| `utils.js` | Toast messages, the confirmation dialog, blocking the page while a form is sent, escaping of text and date formatting |
| `validation.js` | The rules of the forms, the same as on the server ([docs/validation-rules.md](docs/validation-rules.md)), and how a mistake is shown |
| `paged-list.js` | What the runs, conversions and maintenance lists share: filters, sorting, the pager |
| `app.js` | The routes, the check that a page may be opened, the sidebar and the helpers for forms |

How errors reach the user:

- A `401` ends the session: the stored token is removed and the login page opens.
- Every other failure, including "the server cannot be reached" and `403`, goes to the
  page that sent the request, which shows the message where it shows its other errors (in the
  dialog, under the form, in the table) and unblocks the page. A request whose page has no
  handler gets a toast.
- Text from the API or from a user is always inserted as text, never as HTML, so a name such
  as `<b>x</b>` is shown as typed.
- The checks of the pages (a required field, a password rule, an end after its start) run in
  the browser to save a round trip. The API repeats every rule, because it cannot trust the
  browser.

### Known limits

- A toast sits over the top bar for 4 seconds (errors 8). On a phone it is as wide as the
  screen, so in that time a tap on the user menu lands on the toast.
- Updating a run or a conversion on its details page sends several requests (the changed
  material usages and parameter values, then the record itself), not one, so an interruption
  in the middle can leave it half saved. A single request that carries all of it would solve
  this.
- The wizard that creates a run asks for the recipes of the product one request per recipe;
  a `GET /products/{id}/recipes` endpoint would replace those requests.
- Old tokens are not revoked on logout or after a password change (see
  [Roles and test accounts](#roles-and-test-accounts)).
