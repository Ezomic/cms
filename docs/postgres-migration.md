# Moving cms from MySQL to PostgreSQL (CMS-166)

Production ran MySQL. The code now runs on SQLite (local dev and the default test run) and
PostgreSQL (production). MySQL still works but is no longer tested in CI.

The general procedure, hosts and the copy script live in Ezomic/infra: `docs/migration.md` and
`bin/db-copy`. This page covers what is specific to cms. Every step that changes a server, DNS or
a deploy waits for the owner's go.

## Before the move

- This code (the PostgreSQL support) is deployed while production still runs MySQL. Nothing
  changes for MySQL: emails are lowercased on their next write, and lookups match either case.
- Chronos keeps retrying a webhook delivery that fails. While cms is down, bookings queue up at
  Chronos and arrive once it is back. Nothing to pause.

## Runbook

1. **Provision the database** on the target host with the infra playbook (`db: postgres` for
   cms). Its first deploy runs the migrations on the empty database.
2. **Maintenance mode** on the old copy:
   ```bash
   php artisan down
   ```
   Stop `cms-schedule.timer` and the queue worker, so nothing writes during the copy.
3. **Clear the cache table** on MySQL. It is rebuilt on demand, and a cached value containing a
   NUL byte (a serialized object) would stop `db-copy`, which refuses text PostgreSQL cannot
   store:
   ```bash
   php artisan cache:clear
   ```
4. **Lowercase email addresses** on MySQL, so the SSO client (which matches `email` exactly) and
   the case-sensitive unique index on PostgreSQL see one spelling. MySQL's unique index already
   rules out two rows differing only in case, so this cannot collide:
   ```sql
   UPDATE users SET email = LOWER(TRIM(email));
   ```
   Booking uuids need nothing: they have been stored lowercase since CMS-153.
5. **Copy** with `db-copy` (dry run first, then for real):
   ```bash
   ssh root@<old> 'python3 - export --mysql cms' < bin/db-copy |
     ssh root@<new> 'runuser -u postgres -- db-copy import --database cms --dry-run'
   ssh root@<old> 'python3 - export --mysql cms' < bin/db-copy |
     ssh root@<new> 'runuser -u postgres -- db-copy import --database cms'
   ```
   It empties, copies, resets sequences and compares row counts in one transaction, so it can be
   run again. Also rsync `shared/storage/app` (project images, `public/`).
6. **Switch** `DB_CONNECTION=pgsql` (the playbook writes the `DB_` lines), then
   `php artisan config:cache` and `php artisan up`. Start the timer and worker again.
7. **Smoke test:**
   - `/up`, `/`, `/nl`, `/work`, a case study, `/cv.pdf`, `/sitemap.xml`.
   - Log in to `/admin` (login code and passkey), open the dashboard (sparkline, top pages),
     search projects and skills.
   - Bookings: make and cancel a test booking in Chronos; it should appear in `/admin/bookings`
     and then show as cancelled.
   - The contact form, and that its acknowledgement leaves through the queue.
   - `php artisan schedule:list`, then after the next run `storage/logs/schedule.log`.
     `backup:database` logs "Skipped": the server's nightly `app-backup` dumps PostgreSQL.

## Way back

The MySQL database is left untouched by the copy. To return:

1. `php artisan down` on the new copy.
2. Set `DB_CONNECTION=mysql` and the old `DB_` lines again, `php artisan config:cache`.
3. Anything written on PostgreSQL in between (contact submissions, bookings, page views) is not
   in MySQL. Chronos bookings can be re-sent from Chronos; contact submissions have also gone out
   by email. Copy the rest by hand if it matters.
4. `php artisan up`.
