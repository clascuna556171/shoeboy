# Backup & Recovery Runbook

How to get the business data back when something goes wrong.

---

## 1. What a backup contains

| Install | File | Created by |
|---|---|---|
| Local (SQLite) | `shoeboy_backup_YYYYmmdd_HHMMSS.sqlite` | a copy of the database file |
| Deployed (PostgreSQL) | `shoeboy_backup_YYYYmmdd_HHMMSS.sql` | `pg_dump --clean --if-exists` |

Both hold **everything**: customers, orders, payments, expenses, users (with password hashes) and the audit log.

> **Server copies are temporary.** They live on the app's disk, which is erased on restart or redeploy. Download any backup you want to keep. A copy on your own machine is the only one that survives.

---

## 2. Restore from inside the app (recommended)

**Owner → Data Backup & Recovery**

1. Find the snapshot under **Server copies** and press **Restore**.
2. Confirm the dialog. The app takes a safety snapshot of the *current* data first.
3. For PostgreSQL the app enters maintenance mode, replays the dump inside a single transaction, brings the schema up to date, clears the cache, and signs everyone out.
4. If the replay fails, **nothing changes** — the transaction rolls back and the error is written to `storage/logs/laravel.log`.

You can also upload a file: **Restore a backup → Import backup**. On PostgreSQL that accepts a `.sql` dump; on SQLite a `.sqlite` file.

**Before anything is touched, the app checks** that the file exists, matches the expected format, that `psql` is available (on PostgreSQL), and that no other restore is running. If one of those fails you get a sentence explaining which, and nothing is changed.

**Restore history** is kept under *Data Backup & Recovery*, in a file rather than the database — because replacing the database also replaces the audit log that would otherwise record the restore itself. Each attempt shows the file, result, duration and the row counts afterwards.

**Why everyone is signed out:** sessions are stored in the database, so replacing the database replaces the session table.

### If a restore is interrupted

If the process dies mid-restore (a redeploy, a crash), the database transaction is aborted by the dropped connection, so the data is safe. The app may be left in maintenance mode; that marker goes stale after **15 minutes** and is cleared automatically on the next request. To clear it immediately:

```powershell
php artisan up
```

---

## 3. Restore from your own machine (when the app is unavailable)

Useful when the service will not boot, or when you are restoring onto a fresh database.

You need **`psql` 18** (anything older can choke on the dump header).

```powershell
$env:PGPASSWORD = "<password from the Render DATABASE_URL>"

# Replay: one transaction, stop at the first error
psql "postgresql://shoeboy_user@dpg-xxxx.singapore-postgres.render.com/shoeboy?sslmode=require" `
     --single-transaction --set ON_ERROR_STOP=1 `
     -f .\shoeboy_backup_20261214_230000.sql
```

The dump was taken with `--clean --if-exists`, so it drops and recreates its own objects — no need to wipe the schema first. For an older dump that lacks those flags, do this first:

```powershell
psql "$DATABASE_URL" -c "DROP SCHEMA public CASCADE; CREATE SCHEMA public;"
```

Then bring the schema up to the code version:

```powershell
php artisan migrate --force
php artisan cache:clear
```

---

## 4. Verify the restore

```powershell
psql "$DATABASE_URL" -c "select count(*) from orders;"
psql "$DATABASE_URL" -c "select count(*) from items;"
psql "$DATABASE_URL" -c "select max(created_at) from orders;"
```

Compare with the last known-good numbers, then in the app check that:

- the dashboard totals look right
- a recent order opens and lists its items
- reports render without errors

---

## 5. Practise it

A backup nobody has restored is a hypothesis.

1. Take a backup.
2. Press **Restore** on the newest snapshot (this is close to a no-op, which makes it a safe rehearsal).
3. Confirm the data still looks right.

For a full rehearsal, replay the dump into a **scratch** database (Neon and Supabase both have free tiers) — never rehearse a destructive restore against live data you cannot afford to lose.
