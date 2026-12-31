# Deployment

The application runs on [Railway](https://railway.com) as one project with two services:

```
browser --HTTPS--> Railway --HTTP--> app (our Dockerfile: Apache + PHP 8.4) --private network--> MySQL 9.7 + volume
                                      |
                                      +--HTTPS--> Open-Meteo (weather)
```

| What | Address |
|---|---|
| Application | <https://app-production-04898c9b.up.railway.app> |
| Swagger UI | <https://app-production-04898c9b.up.railway.app/backend/public/v1/docs/> |

Railway builds the `Dockerfile` of the connected branch (`milestone5`) and deploys again after every push to it.

## Settings

No password or key is in the repository. The `app` service gets them as environment variables, which
`backend/config/config.example.php` reads (in the image it is copied to `config.php`):

| Variable | Value |
|---|---|
| `DB_HOST` | `${{MySQL.MYSQLHOST}}` (Railway fills in the private address of the service called MySQL) |
| `DB_PORT` | `${{MySQL.MYSQLPORT}}` |
| `DB_NAME` | `production_tracker` (created by our script; not Railway's own `MYSQLDATABASE`) |
| `DB_USER` | `tracker` |
| `DB_PASSWORD` | the password given to `tracker` below |
| `JWT_SECRET` | a new random value: `php -r "echo bin2hex(random_bytes(32));"`. Without it the container refuses to start |
| `PORT` | `8080`, the port Apache listens on; the public domain must point to the same one |

## Deploying from the beginning

### 1. The database

1. In a new project add **Database > MySQL**. Leave its variables alone: Railway stops supporting a database whose
   variables were changed by hand.
2. Connect from your own computer, from the project folder. The tunnel needs the
   [Railway CLI](https://docs.railway.com/guides/cli), an SSH key (`ssh-keygen -t ed25519`) and the `mysql` program on the
   PATH. The database does not have to be opened to the internet for this:
   ```
   npm install -g @railway/cli
   railway login
   railway link
   railway connect MySQL
   ```
3. Check that this is the server on Railway and not the one on your computer, because the script starts with
   `DROP DATABASE`:
   ```sql
   SELECT VERSION();
   ```
4. Import the tables and the sample data, set the clock and create the user of the application:
   ```sql
   source database/production_tracker.sql
   SET PERSIST time_zone = 'Europe/Sarajevo';
   CREATE USER 'tracker'@'%' IDENTIFIED BY 'a-new-password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON production_tracker.* TO 'tracker'@'%';
   ```

The application does not log in as `root`. `tracker` can read and change rows of this one database, but cannot drop a
table or see another database, so a mistake in our code or a leaked password does less damage. `PERSIST` keeps the time
zone after a restart; without it `created_at` would be in UTC while the logs are in Sarajevo time.

### 2. The application

1. Add an **Empty Service** called `app` and enter the variables above first: connected to GitHub without them, it would
   be deployed once with missing settings.
2. **Settings > Source**: connect the repository and choose the branch.
3. **Settings > Networking > Generate Domain**, port `8080`. Railway takes care of HTTPS.

## After every deployment

- [ ] The address opens `/frontend/` over HTTPS, also when it is typed with `http://`
- [ ] `admin@example.com` and `operator@example.com` can log in, `former@example.com` is refused
- [ ] An operator does not see the admin pages
- [ ] A record can be added and deleted
- [ ] The dashboard shows the weather (the server may call Open-Meteo)
- [ ] In Swagger UI the server address starts with `https://` and *Try it out* works
- [ ] `/backend/logs/info.log` and `/database/production_tracker.sql` answer 404
- [ ] `info.log` gets new lines, in Sarajevo time (command below)

## Running it

**Read the logs.** They are inside the container, so every new deployment starts with empty ones:
```
railway ssh --service app -- tail -n 20 /var/www/html/backend/logs/info.log
railway ssh --service app -- tail -n 20 /var/www/html/backend/logs/error.log
```

**Put the sample data back.** The test accounts are public, so anybody can change the data or the admin's password.
Everything that was entered is lost; the user `tracker` and the time zone stay:
```
railway connect MySQL
```
```sql
SELECT VERSION();
source database/production_tracker.sql
```

## When something is wrong

| What you see | Cause |
|---|---|
| The container stops with `JWT_SECRET is not set` | The variable is missing, or was entered on the MySQL service |
| "Application failed to respond" | The port of the domain and `PORT` are not the same |
| "Something went wrong on the server" at login | The database. `error.log` has the reason: `[1045] Access denied` = `DB_USER` or `DB_PASSWORD`, `[1044] Access denied ... to database` = `DB_NAME`, `[2002]` = `DB_HOST` or `DB_PORT` |
| `railway connect` says "No SSH keys found" | Create one with `ssh-keygen -t ed25519` |

## Limits of the free plan

- The trial gives $5 for 30 days (started at the end of December 2026). After that the services may stop until the
  project moves to the free or a paid plan.
- An idle service may be put to sleep, and the first request then takes a few seconds.
- The volume of the database is small (0.5 GB on the free plan). MySQL's own files already take about 0.2 GB.

The same image runs on your own computer with Docker Compose, see
[With Docker instead](../README.md#with-docker-instead) in the README.
