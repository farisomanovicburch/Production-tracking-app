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
