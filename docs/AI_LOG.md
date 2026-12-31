# AI Log

## Milestone 1

### Tools and tasks

**1. Planning Milestone 1**
- **Tool:** Claude Code (Claude desktop app, Code tab), model Claude Opus 5.5.
- **Task:** read the course requirements PDF and my old app
  ([Production-Tracking-App](https://github.com/farisomanovic/Production-Tracking-App),
  read-only, for domain knowledge and lessons, not code); list what Milestone 1 needs; make the design
  decisions the ERD depends on; set up the folder structure, `.gitignore` and the
  one-branch-per-milestone rules in CLAUDE.md.
- **Main prompt:** "List me the things i should do for milestone one. And how we should
  do them etc." Sent with the course PDF, the old repository and my list of new
  features (machine maintenance, EN/BS languages, tracking bag-making machines,
  low-stock warnings, a Bootstrap template).
- **What was generated:** a Milestone 1 checklist, design questions with options, the
  folder structure with `.gitkeep` placeholders, `.gitignore`, CLAUDE.md changes and
  the commit order for the static frontend.
- **What I kept, changed or rejected:** I made the domain decisions from the options
  myself: users only (no separate operators table), conversion runs as their own
  entity, maintenance as a log entered after the work, the potential-buyer field
  dropped, Excel export postponed until after the course. After comparing templates
  with the AI I chose SB Admin (free, MIT); BootstrapMade's AppDashboard is paid and
  its licence doesn't fit a public repository. I rejected the extra `frontend/js/views`
  folder (see below). I kept the folder structure, `.gitignore` and the commit order.

**2. Customising the SB Admin template (Static frontend)**
- **Tool:** Claude Code (Claude desktop app, Code tab), model Claude Opus 5.5.
- **Task:** download SB Admin's CSS and JS, plus local copies of Bootstrap's JavaScript
  and Font Awesome so the app works without internet; build the layout shell
  (`frontend/index.html`) and the colour theme (`frontend/css/app.css`).
- **Main prompt:** a handoff prompt the AI drafted at the end of the planning session
  and I edited, ending with "Start bullet 3."
- **What was generated:** the layout (top bar with EN/BS switch and user menu, sidebar
  with every planned page and the admin-only sections marked, footer), the theme
  overrides, and four colour palettes with contrast checks.
- **What I kept, changed or rejected:** I picked the "Indigo night" palette and the
  name "Production Tracker" from the AI's options. I chose to move the template from
  `assets/vendor/` to `assets/lib/` (see below). I chose to rely on the licence
  headers inside the library files instead of separate licence files (see below).
  I decided to keep SB Admin's 11,000-line CSS whole for now and trim unused rules
  with PurgeCSS once the frontend is finished.

**3. Dashboard, navigation and build order (Static frontend)**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** decide the order for building the pages, spapp and translations; fix the
  top bar; turn the dashboard into the first real page (date and time, weather card
  for the external API, quick actions, low-stock card); decide between a sidebar and
  a bottom navigation bar like in my old app.
- **Main prompts:** "Now is it better to create a single main page first, implement
  spapp then rest of the pages, or implement all pages then connect them with spapp",
  then a list of six changes (move the sidebar toggle out of the app name, add a
  phone-width rule to CLAUDE.md, date and time on the dashboard, a place for the
  weather API, the user's name in the top bar instead of the sidebar, no footer), and
  "I am not sure to keep it as sidebar. I am thinking about buttons at the bottom like
  in the old project".
- **What was generated:** explanations of what each library file does (minified
  Bootstrap JS and Font Awesome CSS, SB Admin's sidebar script, why `styles.css` holds
  all of Bootstrap), the dashboard markup, a clock in `frontend/js/app.js`, a
  comparison of sidebar, bottom bar and a hybrid, and a list of possible dashboard
  widgets.
- **What I kept, changed or rejected:** I chose spapp before the pages, with EN/BS
  translations as their own commit right after spapp so every page gets translation
  keys from the start. I kept the sidebar: I log runs on a PC after they finish, so a
  phone-style bottom bar would not help me. The AI argued against putting navigation
  buttons on the dashboard because the sidebar already has them; I still added list
  buttons (Runs, Conversions, Maintenance) next to the create buttons. I made the
  low-stock card visible to everyone, not only admins, so an operator can warn me when
  I am away. I rejected the extra dashboard widgets it proposed (KPI tiles, recent runs,
  output chart, machine overview) and dropped "in progress" runs, because in practice I
  always log a run once it is finished. I removed the breadcrumb and made the clock bigger.

**4. README draft**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** write the README draft (a Milestone 1 deliverable) with every section the
  course requires: project description, entities and relationships, roles and test
  accounts, the external API and its feature, running the project locally, the Swagger
  link and the live link.
- **Main prompt:** "Update the now empty readme file according to those", sent with the
  README requirements from the course PDF.
- **What was generated:** the full `README.md`. Entities, roles and the weather feature
  come from the design decisions made earlier in Milestone 1; anything that does not
  exist yet (the `.sql` file, `config.example.php`, test accounts, Swagger, the live
  link) is a placeholder that names the milestone that adds it.
- **What I kept, changed or rejected:** I kept the description, the entities, the roles
  and the external API section. I removed the sections on running the app with the
  database, the test accounts, Swagger and the live link for now, because none of those
  exist yet; each one is added in the milestone that creates it (2, 3 and 5), since the
  final README has to contain them.

**5. Final page list**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** settle every page of the application before finishing the sidebar and
  adding spapp.
- **Main prompt:** my list of pages (dashboard, new and list pages for runs,
  conversions and maintenance, users, machines, products, materials, recipes,
  login/signup, a details page for finished jobs and a Machine Setup page), with "If
  you think i am missing any pages let me know."
- **What was generated:** a review of the list with the pages it was missing and the
  design questions behind them.
- **What I kept, changed or rejected:** I added the pages it suggested: Recipe Setup
  (a recipe is a list of materials, like a machine's parameters), Profile (the user menu
  already linked to it), a 404 page, and separate Login and Register pages. I chose
  three details pages (run, conversion, maintenance) instead of one shared page. For
  material deliveries I chose an "Add delivery" button with a modal on the Materials
  page, because I do not need a delivery history. The AI suggested correcting a
  finished job by opening the "New" form filled in with its values; I rejected that as
  too complex and chose an Edit button on the details page that unlocks its fields and
  shows an Update button. I took the AI's suggestion that the sidebar lists only areas,
  not actions: "New run" was removed from it, and new records are created from the
  dashboard or the "New" button on each list page. That also lets every page highlight
  the area it belongs to. I also dropped the EN/BS translations planned in entry 3: I
  am the only person using the app, so they only added complexity. The language switch
  was removed from the top bar; I may add translations after the course.

**6. Single-page navigation with spapp**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** make the frontend a single-page application with spapp, the jQuery router
  from the course: add jQuery and spapp locally, split `index.html` into a shell and one
  view file per page, pass a record id in the address for the details and setup pages,
  show a "does not exist" message for a missing or invalid id, highlight the current
  area in the sidebar, and show Login and Register without the top bar and sidebar.
- **Main prompts:** "do you have the link i gave you earlier for the jquery spapp ... and
  does it use AJAX under the hood", "make sure i understand it properly dont let me vibe
  code it", and "In each message were only doing one step".
- **What was generated:** a line-by-line explanation of spapp's source, five options for
  passing a record id (a variable, `sessionStorage`, the address, modals, our own
  router) with their effect on refresh, the back button and bookmarks, the view files,
  the code in `js/app.js` and `css/app.css`, and browser test scripts run before and
  after each change (kept outside the repository).
- **What I kept, changed or rejected:** I chose to keep the id in the address
  (`#run-detail?id=17`), because it is the only option where refresh, the back button
  and bookmarks all show the right record. I read spapp's source myself and explained it
  back before changing anything, and I typed the change to spapp myself: the route name
  is the part of the address before `?`, and the visible page is marked with a class
  instead of the CSS `:target` rule. I committed the original spapp first, so the next
  commit shows exactly what I changed. When I commented out the old spapp CSS, the AI
  pointed out that Git already keeps the original, so I deleted it instead. I dropped
  the plan to trim the template's unused CSS.

**7. Login and Register pages**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** build the Login and Register pages: a card centred on the app's brand
  colour (these pages have no top bar), forms with Bootstrap's validation styles, and a
  check that both passwords match. Until the backend exists, a valid form only moves to
  the next page.
- **Main prompt:** "I have commited start working on 3a".
- **What was generated:** both views, the form helpers in `js/app.js` (validation,
  clearing a form on every visit, matching passwords), the background colour in
  `css/app.css`, and browser tests written before the code.
- **What I kept, changed or rejected:** I kept everything.

**8. Admin pages**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** build Machines, Machine setup, Products, Materials (with "Add delivery"),
  Recipes, Recipe setup and Users: list tables with Setup, Edit and Delete buttons, one
  dialog per entity used for both Add and Edit, and small "Add" forms under the tables
  on the setup pages.
- **Main prompt:** "3b get to work".
- **What was generated:** the seven views with generic sample data, the dialog and form
  handlers in `js/app.js` (attached once to the whole document so they also serve
  pages loaded later), and browser tests written before the code.
- **What I kept, changed or rejected:** I kept everything.

**9. Runs, conversions, maintenance, profile and 404**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** build the remaining pages: lists with filters for runs, conversions and
  maintenance; a four-step wizard for a new run with a recipe calculator; forms for a
  new conversion (scrap shown as input minus output) and a new maintenance record;
  details pages that open locked and unlock with Edit (Update and Cancel); the profile
  page and the 404 page.
- **Main prompt:** "Build 3c now. Since i dont have time i will not try to understand
  anything ... i just need this 3c built so tommorow i can focus on understanding".
- **What was generated:** eleven views with generic sample data, the wizard, calculator,
  field-order checks and edit handlers in `js/app.js`, and browser tests written before
  the code.
- **What I kept, changed or rejected:** I kept everything.

**10. Draft ERD**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** turn the design decisions, my old app's schema and the fields on the new
  pages into a list of tables, columns and relationships, and draw it as the Milestone 1
  ERD.
- **Main prompt:** "list all the tables, their individual collumns and all the
  relationship ... would you be able to generate a picture as ERD", sent with "Take a
  deep look at the old project and all the new incoming changes. Feel free to suggest
  some ideas or changes."
- **What was generated:** a proposal of 14 tables with columns, keys and checks, the
  relationships, the rules only the backend can enforce, six questions for me, and after
  my answers `docs/erd.md` (a Mermaid diagram GitHub draws itself) with SVG and PNG
  exports.
- **What I kept, changed or rejected:** I kept the proposal and answered its questions:
  I kept the table that links recipes to products (the New run form does not use it
  yet), kept the warm-up and "stable" times and the net and gross weight per unit from
  my old app, added the product length, and chose date-and-time columns for when a run
  starts and ends. I removed the energy meter readings, which I do not need. Operators
  see all runs, because they often need older runs as a reference. The pages still have
  to be brought in line with these changes after Milestone 1.

### Where the AI was wrong

**1. Two folders called `views`**
- **What was wrong:** the AI created `frontend/js/views/` (page JavaScript) next to
  `frontend/views/` (page HTML). Two folders with the same name held different things;
  in MVC terms the JavaScript one held controllers, not views. When I asked, the AI
  first suggested renaming it to `js/controllers/`.
- **How I noticed:** I saw two `views` folders in the project and asked why.
- **How I fixed it:** I asked whether we need that folder at all, since last year page
  logic lived in spapp's `onCreate`/`onReady` callbacks. The AI agreed it isn't needed
  yet. I deleted the folder and its line in CLAUDE.md; page logic stays in `js/app.js`
  until that file grows too big.

**2. Template files in a folder that `.gitignore` ignores**
- **What was wrong:** the plan put the SB Admin files in `frontend/assets/vendor/`.
  The `.gitignore` from the same planning session has the rule `vendor/`, meant for
  Composer. With no slash at the start, it matches every folder named `vendor` at any
  depth, so Git silently ignored the template. The page looked fine on my machine, but
  a fresh clone (what the reviewer gets) would have been unstyled.
- **How I noticed:** the git extension showed no changes for the files in `vendor`, so
  Git was not tracking them.
- **How I fixed it:** I chose to move the files to `frontend/assets/lib/` and keep
  `.gitignore` unchanged. Lesson: after adding files, check that `git status` lists them.

**3. Overstated licence requirements**
- **What was wrong:** the AI told me that "strict MIT compliance means shipping the
  full licence text" next to the library files, so a separate SB Admin `LICENSE`
  file was added and a Bootstrap one was proposed. That was stricter than the
  libraries themselves ask for: Bootstrap's licence page lists one requirement, keeping
  the copyright and licence notice in its CSS and JS files, and Font Awesome's
  `LICENSE.txt` says the comments already in its files are enough attribution.
- **How I noticed:** I made the AI check Bootstrap's licence page and Font Awesome's
  `LICENSE.txt` before answering whether Bootstrap's licence file was really needed.
- **How I fixed it:** I removed the separate licence file and kept the minimum: the
  unmodified licence header at the top of every library file. Lesson: check what a
  licence actually requires in the author's own words, and never strip those headers
  (for example when minifying or trimming CSS later).

**4. Advice that would have caused rework (translations)**
- **What was wrong:** the AI first recommended building the EN/BS translation
  mechanism separately from spapp, implying it could wait because translations are not
  graded in this part. If I had built all pages first, every finished page would have
  needed translation keys added afterwards, the same rework the AI had just used as
  its argument for doing spapp before the pages.
- **How I noticed:** I asked the AI to remind me what we had decided about EN/BS. While
  explaining it again, the AI saw the contradiction and corrected its recommendation.
- **How I fixed it:** I chose to build translations as a separate commit right after
  spapp and before any page, so every page is written with translation keys from the
  start. Lesson: when the AI gives a reason for one decision, check that it applies the
  same reason to the next one.

**5. A Bootstrap class from the wrong version**
- **What was wrong:** for the dashboard header the AI used `column-gap-3`, a class that
  exists only in Bootstrap 5.3. The template uses Bootstrap 5.2.3, so the class would
  have done nothing, without any error in the browser.
- **How I noticed:** the AI searched the local `styles.css` for every class it had used
  and found no `column-gap-3` rule.
- **How I fixed it:** it was replaced with `gap-2`, which exists in 5.2. Lesson: check
  classes against the CSS file we actually ship, not against the latest Bootstrap
  documentation.

**6. Dashboard that broke at phone width**
- **What was wrong:** the first version of the low-stock table was wider than a 360px
  screen (the Status column was cut off and "500 kg" broke onto two lines), and the
  quick-action buttons came out with uneven widths and two-line labels on a phone.
- **How I noticed:** the AI took screenshots of the page at 360px wide, which the new
  CLAUDE.md rule requires for every frontend change.
- **How I fixed it:** the Minimum column is hidden on phones (the status badge already
  shows how short a material is), numbers no longer wrap, and each pair of quick-action
  buttons is stacked at full width. Lesson: a page that looks right on my PC proves
  nothing about a phone; check it at phone width every time.

**7. Editing a finished job through the "New" form**
- **What was wrong:** to correct a finished run, conversion or maintenance record, the
  AI suggested an Edit button that opens the "New" form filled in with the saved values,
  so every "New" form would work in two modes. New Run is a multi-step wizard, and
  filling a wizard with saved values, while keeping its steps and dependent fields
  correct, is far more complex than the problem needs.
- **How I noticed:** I thought about how it would work for the New Run wizard, saw that
  it added unnecessary complexity, and asked for a different approach.
- **How I fixed it:** the Edit button on the details page unlocks the fields on that
  same page and shows Update and Cancel buttons. All fields sit in one
  `<fieldset disabled>`, so one attribute locks or unlocks them all. Fields that
  other fields depend on (the machine, product and recipe of a run; the machine and
  products of a conversion) stay locked; if one of them is wrong, the record is deleted
  and logged again. The "New" pages and the details pages share one validation function
  per entity. Lesson: the AI's first idea reused existing code, but reusing it was more
  complex than building a simpler page; ask how a suggestion works for the hardest case.

**8. A bug described as always happening when it only happens sometimes**
- **What was wrong:** the AI reported that opening a long page straight from its address
  (a bookmark, a new tab) always scrolls the page so its heading hides under the fixed
  top bar, and that it happens whenever the page is taller than the window. In fact it
  only happens sometimes: the browser jumps to the section named in the address only if
  spapp has loaded that page before the browser finishes loading, which happened in 1
  of 4 tries.
- **How I noticed:** I tried to reproduce it on a phone-sized window in a new tab and
  it did not happen, so I told the AI. It measured again and found the timing race.
- **How I fixed it:** one CSS rule, `scroll-margin-top: 80px` on the page sections, makes
  the jump, whenever it happens, stop where the page normally sits (56px top bar plus
  the 24px space above each heading). The test performs the jump itself instead of
  waiting for the race, so it fails without the rule every time. Lesson: reproduce a
  reported bug myself before accepting it, and be suspicious of bugs that only one
  person can see.

## Milestone 2

### Tools and tasks

**1. Planning Milestone 2**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** turn the Milestone 2 requirements into steps with one commit each, using the
  course repository's week-03 DAO code as the reference for syntax.
- **Main prompt:** "We now need to implement milestone 2. First we will create steps that i
  will need to do in order to finish the milestone … For dao layer syntax and context use
  this github repo … First plan all the steps and write where each commit should be for
  clean history".
- **What was generated:** a step plan with eight commits, and questions about the test
  tool, method naming, when the database may be dropped, and who creates the branch.
- **What I kept, changed or rejected:** I kept everything the plan was good.

**2. PHP, Composer and the database server**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** install Composer, decide which PHP version to develop on, and make the local
  PHP and database usable for the backend and its tests.
- **Main prompt:** "do you think we should use newer version of php and phpunit. I also
  heard about php2shell and the vunreablitys about php so what do you suggest".
- **What was generated:** an assessment of the PHP2Shell flaws and of PHP 8.2's end of
  support, two options (keep XAMPP's PHP 8.2 or install PHP 8.4), step-by-step install
  instructions, and the finding that the database on port 3306 is a separate MySQL 8.0
  service, not XAMPP's MariaDB.
- **What I kept, changed or rejected:** I choose to move to MySQL intead of MariaDB and newer PHP version.

**3. Database schema and sample data**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** write `database/production_tracker.sql` from the ERD, with sample data matching
  the Milestone 1 pages, and tests written before each constraint and before the data.
- **Main prompts:** my answers to its questions: which constraints get a test, the order of
  a run's times ("warmup started at < started at < stable at < ended at and always like
  this"), unique recipe names, and the test passwords.
- **What was generated:** 15 tables with named keys and checks, the sample data, a test
  bootstrap that rebuilds the database before every run, and tests for six constraints and
  for the sample data.
- **What I kept, changed or rejected:** The database looked okay so i left everything.

**4. DAO layer**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** BaseDao with generic CRUD and one DAO per table, test-first.
- **Main prompt:** "Okay lets move to step 4 while you start working on it just give me all
  the substeps of it".
- **What was generated:** `BaseDao` (shared connection, prepared statements, a column
  whitelist), 15 DAOs with JOIN queries for the list and setup pages, tests for each, and
  sabotage runs showing that each important test can fail.
- **What I kept, changed or rejected:** Everything.

**5. Documentation**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** bring the README, the ERD and CLAUDE.md in line with the database and DAOs.
- **Main prompt:** "Okay start working on commit 7 as always write the substeps of it".
- **What was generated:** README sections on test accounts and running the project, the ERD
  matching the SQL with re-rendered pictures, and new backend rules in CLAUDE.md.
- **What I kept, changed or rejected:** Everything.

### Where the AI was wrong

**1. The wrong database server**
- **What was wrong:** the AI assumed the database was XAMPP's MariaDB and had me limit
  MariaDB to my own computer. The server on port 3306 was a separate MySQL 8.0 service
  installed a year earlier, so the change did nothing and the database stayed open to the
  network.
- **How I noticed:** the port check I ran afterwards still showed port 3306 open on all
  network addresses, and the AI traced it to the MySQL80 service.
- **How I fixed it:** I chose to use MySQL 8 (the course requires MySQL), limited that
  server and its second port (33060) to 127.0.0.1, and left XAMPP's MariaDB unused.
  Lesson: check which program is really listening before changing a configuration file.

**2. A PHP version picked without checking its security status**
- **What was wrong:** the AI's first `composer.json` targeted XAMPP's PHP 8.2 and PHPUnit 11
  without checking whether PHP 8.2 was safe. XAMPP's 8.2.12 is affected by the PHP2Shell
  flaws, and PHP 8.2 stops getting security fixes on 31.12.2026, before the Milestone 5
  deployment.
- **How I noticed:** I asked about PHP2Shell before running `composer install`.
- **How I fixed it:** I installed PHP 8.4.27, moved to PHPUnit 13, and limited XAMPP's Apache
  to my own computer. Lesson: check the support status of a runtime before building on it.

**3. A wrong prediction of the assertion count**
- **What was wrong:** the AI predicted "OK (7 tests, 8 assertions)"; PHPUnit reported 13,
  because `expectException` and `expectExceptionMessageMatches` count as assertions too.
- **How I noticed:** I compared the number in the output with the prediction and asked.
- **How I fixed it:** nothing in the code was wrong; the AI corrected its explanation.
  Lesson: compare the output with the prediction, not only "OK" with "FAIL".

**4. Test data that collided with the sample data**
- **What was wrong:** the schema tests created a test user `operator@example.com`. Once the
  sample data seeded the same email, four schema tests failed on the unique email rule. One
  of them would even have passed for the wrong reason without its check on the exception
  message.
- **How I noticed:** the green run after the sample data commit had four failures.
- **How I fixed it:** the tests use their own emails, and later all test data comes from
  helpers that number every code and email. Lesson: test data must never reuse values that
  real or sample data can contain.

**5. A test file cut off halfway**
- **What was wrong:** the AI wrote several test files in one shell command, which stopped
  partway. `ConversionRunParameterValueDaoTest.php` ended in the middle of a line and
  `MaintenanceRecordDaoTest.php` was missing.
- **How I noticed:** VS Code showed "Unclosed '['" in that test file.
- **How I fixed it:** the AI rewrote both files with its file tool and checked every test file
  with `php -l`. Lesson: after generated code is written, check that the files are complete.

## Milestone 3

### Tools and tasks

**1. Getting ready for Milestone 3**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** understand the Milestone 2 code before building on it, compare the ERD with the
  real SQL, and add what the services would need from the database.
- **Main prompt:** This is the last respons on my milestone 2. Before I start working on mileston 3 generate these steps for me so we can do them one by one and then move on to milestone 3.
- **What was generated:** lessons with check questions on the SQL file, PDO and SQL
  injection, BaseDao, the child DAOs and PHPUnit; `is_active` on machine parameters and
  strict maintenance durations; a fix for empty inserts and real prepared statements; DAO
  queries for the cross-table rules (machine-product links, recipe-product links, the
  default recipe, active parameters, stock changed in one statement).
- **What I kept, changed or rejected:** Kept everything 

**2. Planning Milestone 3**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** turn the four Milestone 3 requirements (services, routes, OpenAPI, external API)
  into commits, following the course repository's week-04 to week-06 code.
- **Main prompt:** "let's move to M3".
- **What was generated:** a plan with eleven commits and four decisions for me: the external
  API, how to test the routes, 400 or 409 for broken rules, and whether a production run is
  created with one request or several.
- **What I kept, changed or rejected:** kept everything

**3. API foundation and the users API**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** FlightPHP front controller, Swagger UI, the service layer foundation, and the
  first full resource.
- **Main prompt:** Start working on planned commits
- **What was generated:** `index.php` with one error handler that turns every exception into
  `{"status", "error"}`, `server.php`, the Swagger setup, the exceptions that carry their HTTP
  status, `Validator`, `BaseService`, savepoint transactions in `BaseDao`, the users API with
  hashed passwords, and route tests that start a real PHP server and check that every status
  is documented.
- **What I kept, changed or rejected:** Everything was kept

**4. Master data APIs: machines, products, materials, recipes**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** services, routes and documentation for the master data and its links.
- **Main prompt:** Move on to the following commit
- **What was generated:** services with duplicate-name checks, machine type locked after
  creation, stock changed only through deliveries, recipe percentages added up in whole
  hundredths so a correct recipe is not refused by a floating-point error, and one default
  recipe per product swapped in one transaction.
- **What I kept, changed or rejected:** Kept everything

**5. Production runs, conversions and maintenance**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** the core records of the app, with the rules the database cannot check and the
  stock movements.
- **Main prompts:** "Lets work on the next commit shall we", then "continue and finish the
  whole commit in one go dont split it into 6 parts", and the same for conversions and
  maintenance.
- **What was generated:** four questions about the rules, which I answered: every active
  parameter needs a value, usages only for recipe materials, deactivated master data refused
  for new runs, and a run returned with its values and usages. Then: one request that saves a
  run, its values, its usages and the stock decrease in one transaction; usages that move the
  stock by the difference when edited; conversions with the same rules and no stock;
  maintenance where every field stays editable and a deactivated machine is allowed.
  Every new test was seen failing first, or proven with a sabotage.
- **What I kept, changed or rejected:** Kept everything

**6. External API: Open-Meteo**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** replace the planned OpenWeather, which needs an account, and build the weather
  endpoint.
- **Main prompt:** "https://open-meteo.com/ Before we continue can you check would this work.
  OpenWeather asks to log in i dont want to do that".
- **What was generated:** a check of the course requirement (no key needed), a real test
  call, the terms of use, and later `GET /weather` with timeouts, a 503 and a log entry for
  every failure, the weather codes turned into text, a thunderstorm warning, a fake
  Open-Meteo for tests without internet, and the CC BY 4.0 credit on the dashboard card.
- **What I kept, changed or rejected:** Kept everything

**7. Documentation**
- **Tool:** Claude Code (VS Code extension), model Claude Opus 5.5.
- **Task:** bring the README, the ERD notes and CLAUDE.md in line with the finished API.
- **Main prompt:** "continue with commit 11 in one go".
- **What was generated:** README sections on the REST API, Swagger, Open-Meteo and running
  the project with one PHP server; the ERD's rules with the service that enforces each one;
  CLAUDE.md rules for services, routes and route tests.
- **What I kept, changed or rejected:** Kept everything

### Where the AI was wrong

**1. A test that expected the wrong numbers**
- **What was wrong:** the weather test for the next hours expected temperatures read from
  the wrong positions in the fake forecast (12.0 °C at 18:00 where the fixture had 13.9).
- **How I noticed:** the first run after the code was written failed that test, and the
  difference showed that the code picked the right hours and the test did not.
- **How I fixed it:** the AI corrected the expected values. Because the test was now written
  after seeing the code's output, it no longer proved anything on its own, so the AI broke
  the code twice on purpose (forecasts two hours apart, the current hour counted as a
  forecast) and both times the test failed. Lesson: a test corrected after the code needs
  a new sabotage.

**2. A broken PHPUnit configuration**
- **What was wrong:** the AI wrote a comment in `phpunit.xml` that contained the command
  option with two hyphens. XML does not allow two hyphens in a row inside a comment, so
  PHPUnit refused the whole file and no test ran.
- **How I noticed:** the test run printed "Double hyphen within comment" and nothing else.
- **How I fixed it:** the comment was reworded. Lesson: an empty test run is a failure too,
  not a pass.

**3. HTTPS that did not work on my computer**
- **What was wrong:** the plan assumed PHP could call an HTTPS address. My PHP 8.4 had no list
  of trusted certificate authorities, so every call to Open-Meteo failed with "unable to get
  local issuer certificate". All offline tests had passed, because the fake Open-Meteo uses
  plain HTTP.
- **How I noticed:** the one test against the real Open-Meteo failed. The weather endpoint
  handled it as designed: it logged the reason and answered 503.
- **How I fixed it:** I chose the fix: Mozilla's certificate list, checked against its
  published checksum, saved in `C:\php\8.4\extras\ssl\` and set in `php.ini`. The README now
  has this step. Turning certificate checks off was rejected, because then anyone between the
  server and Open-Meteo could fake its answers. Lesson: tests against a fake prove the logic,
  not the connection, so one live test is worth keeping.

## Milestone 4

### Tools and tasks

**1. Planning Milestone 4 and the debt in todo.md**
- **Tool:** Claude Code, model Claude Sonnet 5.5.
- **Task:** read the Milestone 3 code and the Milestone 4 requirements, and write down everything
  that was missing or wrong, with the file and line that shows it, before building anything.
- **Main prompt:** a request to audit the project against the requirements and list the
  work for Milestone 4.
- **What was generated:** `todo.md` with 21 numbered items, the decisions that go with them, and a
  table of the commits for the milestone.
- **What I kept, changed or rejected:** I decided that the token holds only the user's id and that
  the role and the active flag are read from the database on every request, so a deactivated user
  or a changed role counts at once. This departs from the lecture, which trusts the token.

**2. Logging and error handling (commits 1 to 4, lecture 7)**
- **Tool:** Claude Code, model Claude Sonnet 5.5.
- **Task:** a Logger for `info.log` and `error.log`, one error middleware, a log line for every
  request, and a log line for every call to Open-Meteo.
- **Main prompt:** the commits were worked through one at a time, as in Milestone 3.
- **What was generated:** a Logger that never writes passwords or tokens, `ErrorMiddleware` that
  turns every exception and every unknown address into the same JSON, request logging with the
  user, and tests that read the log files of a test server.

**3. Login, JWT and protecting the API (commits 5, 6a, 6b)**
- **Tool:** Claude Code, model Claude Sonnet 5.5.
- **Task:** register, login, `GET /auth/me`, `AuthMiddleware` on every route except login and
  register, and the 401 answers in Swagger.
- **What was generated:** `AuthService`, the middleware, the *Authorize* button in Swagger UI, a
  test that calls every route without a token and expects 401, and a header rule in `.htaccess` so
  Apache hands the token to PHP.
- **What I kept, changed or rejected:** I chose that registering always creates an operator. The AI
  built `AuthMiddleware` one commit earlier than planned (`GET /auth/me` needed it) and said so.

**4. Roles, ownership and the own account (commits 7, 8a to 8d)**
- **Tool:** Claude Code, model Claude Sonnet 5.5 (8d: Claude Opus 5.5).
- **Task:** admin-only routes, operators who change only their own records, and the profile
  endpoints.
- **What was generated:** `RoleMiddleware`; the role matrix as data in one file that a test reads, so
  a new route cannot be forgotten; `docs/permission-matrix.md`; ownership checks for runs,
  conversions, maintenance records and the rows under them; `PUT /auth/me` and
  `PUT /auth/me/password`.
- **What I kept, changed or rejected:** I decided that operators write only runs, conversions and
  maintenance records and only their own, and that the rows under a run are checked through the
  run. The lecture blocks only deleting yourself; I extended it to deactivating and demoting
  yourself, because users are deactivated and never deleted. For the profile I chose: the name only,
  the password only with the current one, the email left to an admin. I decided that a wrong
  current password is a 400, not a 401, because the user is logged in.

**5. Filters, paging and sorting for the long lists (commit 9)**
- **Tool:** Claude Code, model Claude Opus 5.5.
- **Task:** the filter forms of runs, conversions and maintenance needed an API behind them.
- **What was generated:** three options (filter on the server and sort in the browser, everything on
  the server with a total, or only a count header); then `PagedService` and `PagedDao`, allow-lists
  for filters and sort columns, `GET /operators` for the operator filter, and Swagger parameters.
- **What I kept, changed or rejected:** I chose everything on the server with `{data, total, page,
  per_page}`, because I will use the app in my business and the lists will grow. I kept the notes
  search. I rejected the DataTables library for these lists. I rejected an index on `started_at`
  (see "Where the AI was wrong").

**6. Low-stock, stock status and recipe totals (commits 10, 13b, 13c)**
- **Tool:** Claude Code, model Claude Opus 5.5 (10) and Claude Sonnet 5.5.
- **Task:** feed the dashboard's low-stock card and the Materials and Recipes pages from the API.
- **What was generated:** `GET /materials/low-stock`; a calculated `stock_status` (`none`, `out`,
  `low`, `ok`) on every material; `item_count`, `total_percentage` and `is_complete` on every recipe,
  summed exactly in SQL so `90.2 + 0.9 + 8.9` is 100; the tests, written first.
- **What I kept, changed or rejected:** I decided that `stock_status` is on every material read, so
  the page and the dashboard cannot disagree.

**7. Syncing the pages with the database (commit 11)**
- **Tool:** Claude Code, model Claude Opus 5.5.
- **Task:** the pages still had fields from an older design (energy meters) and lacked fields the
  schema has (warm-up, stable time, weights per unit, product length).
- **What was generated:** the corrected forms, checked at 360, 768 and 1280px in a headless browser.
- **What I kept, changed or rejected:** I chose one date-and-time field for the start and the end of
  runs and conversions (instead of a date field plus a time field), and I accepted all four extra
  fixes the AI offered.

**8. Planning the frontend after lecture 10**
- **Tool:** Claude Code, model Claude Sonnet 5.5.
- **Task:** an outline of the frontend commits and a check for gaps. No code.
- **What was generated:** six commits split into parts, and the question whether the pages call
  `RestClient` directly (lecture 10) or through `js/services/` (week 11).
- **What I kept, changed or rejected:** I chose that the pages call `RestClient` directly, for
  simplicity and a short request trace, and that the split is Milestone 5. I skipped DataTables, set
  the lists to open on the last 30 days (the AI had suggested 90), and let `stock_status` come from
  the API. I decided that registering has no role choice.

**9. Connecting the pages to the API (commits 12 to 16)**
- **Tool:** Claude Code, model Claude Sonnet 5.5.
- **Task:** login, register and logout; machines, products, materials, recipes and users; the run
  wizard, conversions and maintenance; the dashboard and the profile; then deleting the stand-in
  form handlers and a click-through at 360px.
- **What was generated:** `config.js`, `auth.js`, `rest-client.js`, `utils.js`, `paged-list.js`, one
  `pages/*-page.js` per page, and a script for each part that drove a real headless Edge: it logged
  in, clicked and typed, and printed pass or fail. The expectations came from the API, never from the
  sample data, because my own testing changes the database.
- **What I kept, changed or rejected:** I asked for one message per part (build it, verify it,
  explain it, then wait), and I committed each part myself.

**10. Phone problems found by the click-through**
- **Tool:** Claude Code, model Claude Sonnet 5.5.
- **Task:** use the real mouse and keyboard at 360px, and report what a thumb cannot do.
- **What was generated:** four findings with steps to reproduce each (one of them was withdrawn, see
  below), then the fixes I accepted: the sidebar closes when a link is tapped, and a request that gets
  no answer or a 403 now reaches the page's `onError`, so a stuck Save button and a list that said
  "Loading…" for ever work again. Both had their browser check written first and seen failing. The
  third, closing the sidebar when the dark area is tapped, was changed without a browser check, at my
  request, because I wanted to test it myself.
- **What I kept, changed or rejected:** I dropped the toast problem. The AI proposed two fixes and I
  rejected both; I judged it not worth the cost. I also asked the AI to check two things I saw in my
  browser (a clipped "Unlock to save this login" bar and a lost cursor); it found that our page keeps
  focus and that the bar is the Bitwarden extension's.

**11. Documentation**
- **Tool:** Claude Code, model Claude Sonnet 5.5.
- **Task:** bring the README and CLAUDE.md in line with Milestone 4, write this log, and draft the
  pull request description.
- **Main prompt:** "Lets move to docs now."
- **What was generated:** the README sections on login, logs and the frontend, with its known limits;
  the CLAUDE.md rules for the middleware, ownership, `RestClient` and the paged lists; this section;
  the pull request description.

### Where the AI was wrong

**1. An audit that was wrong twice**
- **What was wrong:** the first audit said that runs allow equal start and end times, and that the
  README has no test accounts.
- **How I noticed:** each todo item was checked against the code line by line. Runs and conversions
  have no start/end check on the pages at all (only maintenance allows equal times), and the README
  lists the three test accounts.
- **How I fixed it:** both entries in `todo.md` were corrected and say that the audit was wrong.
  Lesson: an audit is a claim, and every claim needs the file and line that shows it.

**2. An invalidation scheme that could not work**
- **What was wrong:** to log out old tokens after a password change, the AI proposed a
  `password_changed_at` column and comparing it with the token's issue time.
- **How I noticed:** I asked how it would work. The token's `iat` has whole seconds, so a password
  changed and a token issued in the same second cannot be told apart.
- **How I fixed it:** the AI corrected the proposal to a version number in the user row and in the
  token. I decided not to build it in this milestone; the README names it as a limit.

**3. An index that did not help**
- **What was wrong:** the AI expected an index on `started_at` to make the lists fast.
- **How I noticed:** it measured with 60,000 runs. A list with a date filter went from 148 to 2
  ms, but the first page without a filter stayed at about 1.2 s, because the joins undo the index
  order.
- **How I fixed it:** I discarded the index. The lists open on the last 30 days instead, which
  uses the filter that is fast.

**4. A reminder read as an order**
- **What was wrong:** I asked the AI to remind me to add a line about the index to `todo.md`. It built
  the index and a schema test.
- **How I noticed:** I told the AI that I had meant a line in `todo.md` for after the milestone, not
  code.
- **How I fixed it:** the code was discarded. Lesson: when a request can mean "tell me" or "do it",
  the AI should ask.

**5. Swagger schemas that vanished**
- **What was wrong:** the AI put a query parameter and a schema in one class for the filter
  parameters. swagger-php then nested the schemas under the parameter and every shared schema
  disappeared from the generated document.
- **How I noticed:** the generated document no longer listed the schemas.
- **How I fixed it:** the parameters live on their own class, `ListParameters`.

**6. A sabotage that changed nothing**
- **What was wrong:** to prove a test could fail, the AI broke a line of the code, ran the suite and
  reported it. But the file has Windows line endings, the search text had Unix ones, so zero lines
  were replaced, and the suite was green because the code was untouched.
- **How I noticed:** the suite stayed green with the "broken" code, so the AI checked how many lines
  the replacement changed.
- **How I fixed it:** the sabotage was repeated with the right line endings, and the test went red.
  Lesson: a sabotage must show the failure message before it counts.

**7. Handoff prompts that were out of date**
- **What was wrong:** a handoff prompt for a new chat said that a part of the work was not yet
  committed when I had already committed it (the first time commit 8b, the second time the dashboard,
  `4183f12`).
- **How I noticed:** the second time, `git log` and `git status` at the start of the session showed a
  clean tree and the commit.
- **How I fixed it:** the AI trusted git, not the text of the prompt. Lesson: a handoff prompt is a
  memory, and the repository is the fact.

**8. A bug that only the browser could show**
- **What was wrong:** after Cancel on a form, the calculated texts (scrap, duration, unit) still
  showed the values of the abandoned edit.
- **How I noticed:** the check that drove a real browser clicked Edit, typed, pressed Cancel and read
  the page. No PHP test could have seen it.
- **How I fixed it:** `resetForm()` now works the calculated texts out again.

**9. A finding that did not exist**
- **What was wrong:** the AI reported that the page keeps its scroll position when it opens another
  page, so a record opened from the bottom of a list would be hidden.
- **How I noticed:** I asked for steps to reproduce each finding. The AI ran them again and the new page
  opened at the top. The first measurement was spoiled by a smooth scroll that had not finished and by a
  test block that never went away.
- **How I fixed it:** the finding was withdrawn before any code was written. Lesson: measure again
  before asking somebody to act on a claim.

**10. Browser checks that depended on the day**
- **What was wrong:** two of the AI's browser checks compared the number of records "from today" with
  the number "of the last 30 days". They passed only while all test records were from the same day.
- **How I noticed:** the day after I had entered records by hand, both failed, and the page was fine.
- **How I fixed it:** both now compare the same range. A second check, for the profile page, expected
  that a name of one letter set by a script is refused by `minlength`; browsers apply `minlength` only to
  typed text. The check now types the letter.

**11. A problem that was not worth a fix**
- **What was wrong:** the AI treated a toast that covers the user menu on a phone as a defect and
  proposed fixes. The first (toasts at the bottom) covered the Update button instead, and its own
  check showed it. The second (the toast ignores the pointer and loses its close button) changed how
  toasts behave for a small gain.
- **How I noticed:** I read the cost of each fix next to what it solved and decided it was a minor
  problem.
- **How I fixed it:** I rejected both. The README lists it under known limits. Lesson: a finding comes
  with a cost for its fix, and the user decides if it is worth paying.

## Milestone 5

### Tools and tasks

**1. Planning Milestone 5**
- **Tool:** Claude Code, model Claude Sonnet 5.5.
- **Task:** read the requirements and the lectures, and split the milestone into small commits.
- **Main prompt:** "We are done with milestone4 now its time for milestone 5."
- **What was generated:** a table of commits in `todo.md`, with the lecture each one belongs to and the
  decisions that were still open.
- **What I kept, changed or rejected:** I chose a PHPUnit test for checking the frontend structure instead of a
  script with grep commands, so one command checks the whole project. I postponed the choice of the
  validation library until I had studied lecture 12.

**2. Frontend MVC (lecture 11)**
- **Tool:** Claude Code, model Claude Sonnet 5.5 (up to the production runs) and Claude Opus 5.6 (conversions,
  maintenance, dashboard).
- **Task:** move every request out of the page scripts into `js/services/` and turn the page scripts into
  controllers.
- **Main prompt:** "Start working on the first commit and after each commit give me a commit message", then
  "Next commit".
- **What was generated:** ten services, the controllers, and `FrontendStructureTest`, which fails when a view has
  a script, a service touches the page or a controller calls `RestClient`. The pages not moved yet were on a
  list of exceptions that got shorter with every commit and is gone now. For each part a headless browser
  recorded the requests (method, address, body) before and after, and the two lists had to be equal.
- **What I kept, changed or rejected:** I reviewed and committed every part myself.

**3. Validation and security (lecture 12)**
- **Tool:** Claude Code, model Claude Opus 5.6.
- **Task:** the same form rules in the browser and on the server, blocking the page while a form is sent,
  security headers, and a check against stored XSS.
- **Main prompt:** "We will use jQuery and go how lab goes."
- **What was generated:** `validation.js` with the rules of all forms, `docs/validation-rules.md` with the browser's
  and the server's rule next to each other, `SecurityHeadersMiddleware`, and a test that finds values put into
  HTML without `Utils.escape()`. On the server: wrong types, NUL bytes and passwords over 72 bytes (bcrypt
  ignores the rest) are now a 400.
- **What I kept, changed or rejected:** the AI recommended keeping the HTML5 attributes. I chose the jQuery
  Validation plugin, the way of Lab 12. I also asked for the problems it had only reported (a list sent as
  a name, a NUL byte in a date, a too large order number) to be fixed and not left for later.

**4. Choosing the hosting (lecture 13)**
- **Tool:** Claude Code, model Claude Opus 5.6.
- **Task:** compare hosts for PHP 8.4 with MySQL.
- **Main prompt:** "In lab they mention 2 solutions but i want you to consider this option aswell:
  https://www.alwaysdata.com/en/"
- **What was generated:** a comparison of alwaysdata, Railway, Render and, later, Azure, InfinityFree and others.
- **What I kept, changed or rejected:** we first chose alwaysdata and then Railway (see "Where the AI was wrong").
  I decided against a CI workflow, because it is not required for the project.

**5. Private files and the Docker image**
- **Tool:** Claude Code, model Claude Opus 5.6.
- **Task:** before going online, stop the server from handing out logs and other private files, and package the
  application for Railway.
- **Main prompt:** "I do not want to blindly do the docker part. I think docker is a valuable piece of knowledge so i
  want to learn as we go."
- **What was generated:** a list of what is public (`frontend/` and `backend/public/`) in `server.php` and the
  `.htaccess` files, with tests written first; the `Dockerfile`, `docker-compose.yml` and the Apache settings.
- **What I kept, changed or rejected:** I installed WSL and Docker, built the image and started the containers
  myself, and the AI explained the files and the output.

**6. Deployment and documentation**
- **Tool:** Claude Code, model Claude Opus 5.6.
- **Task:** the database and the application on Railway, the checklist on the live link, `docs/DEPLOYMENT.md`, the
  README, CLAUDE.md, this log and the pull request description.
- **What was generated:** the steps, which the AI first tried on the same MySQL version (9.7.4) in a temporary
  container, and the documentation.
- **What I kept, changed or rejected:** I did the steps on Railway myself. The first login answered 500; the AI read
  the error log and narrowed it down to the password of the database user. The mistake was mine: I had missed
  one capital letter. The AI had first recommended resetting the data every night and later, when it saw
  the work, resetting by hand; I chose by hand.

### Where the AI was wrong

**1. A free host that wanted a credit card**
- **What was wrong:** the AI recommended alwaysdata and said that no credit card is needed. It had read that on the
  home page and never opened the page for signing up.
- **How I noticed:** I tried to create the account and was asked for a card. The registration page says that
  a card must be validated.
- **How I fixed it:** we compared other hosts and chose Railway, which needs no card and has real MySQL. Lesson:
  check a claim where it is applied, not where it is advertised.

**2. A redirect to an address that does not exist**
- **What was wrong:** in the first Apache settings, opening `/` redirected to the port inside the container, so the
  main link would probably not have opened on Railway. The first correction had no effect either.
- **How I noticed:** the AI ran the settings on a real Apache (from XAMPP) before the image was built and read the
  `Location` header.
- **How I fixed it:** `docker/apache.conf` now writes the redirect itself, with the scheme and the host the visitor
  used. It was checked again on the live link.

**3. A security fix with a crash in it**
- **What was wrong:** the new code that keeps private files private stopped with an uncaught error when the address
  contained a NUL byte (`/%00`), because `realpath()` does not accept one.
- **How I noticed:** all tests were green, but the AI also tried strange addresses by hand and found the error
  in the server's output.
- **How I fixed it:** a test with that address was added and seen failing, then the code was corrected. Lesson: green
  tests only cover the cases somebody thought of.

**4. A comparison of two empty lists**
- **What was wrong:** the script that compares the requests before and after a change had put its printing step in the
  wrong place. It recorded nothing, and two empty lists are "identical".
- **How I noticed:** the AI saw that the number of recorded requests was 0.
- **How I fixed it:** the script was corrected and the comparison repeated with 56 requests. Since then the number is
  checked first. Lesson: "no difference" means nothing until you know that something was compared.

**5. A setting that would have cost the support of the database**
- **What was wrong:** the AI told me to set the time zone with a variable on Railway's MySQL service.
- **How I noticed:** Railway warned that it stops supporting a database whose variables are changed by hand. I
  stopped there and asked.
- **How I fixed it:** the time zone is set inside MySQL with `SET PERSIST time_zone`, which also survives a restart.

**6. An error table written from memory**
- **What was wrong:** the first version of `docs/DEPLOYMENT.md` said that a wrong database name gives "Unknown
  database".
- **How I noticed:** the AI caused the mistakes on purpose on a temporary database. The real message is "Access
  denied ... to database", because our user may not even know which other databases exist.
- **How I fixed it:** the table now has the messages that were really seen.

**7. My configuration file in the chat**
- **What was wrong:** to compare the settings, the AI printed all files in `backend/config/`, including my
  `config.php` with the local database password and the JWT secret.
- **How I noticed:** the AI reported it at the end of its answer.
- **How I fixed it:** the deployed application has a different password and a different secret. Lesson: a file that is
  kept out of Git should be kept out of the chat too; the template would have been enough.
