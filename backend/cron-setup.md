# Cron setup — document purge (Stage C)

## What runs
`backend/bin/purge-documents.php` — invokes `KabaroReview::purgeExpiredDocuments()`, which
marks `verification_documents.deleted_at` and unlinks the on-disk file for every request
that was **decided >72h ago** or **expired (30-day TTL) without a decision**. This is G4 from
the Stage A design. No manual intervention, ever.

## cPanel registration

1. cPanel → **Cron Jobs** → **Add Cron Job** → Common Settings: **"Every 3 hours"**
   → Command box paste the **exact** line below (it already redirects output to /dev/null).
2. Hit **Add Cron Job**.
3. Verify with **Current Cron Jobs** — the line will appear. Click the (i) / "View
   in advanced mode" to confirm the timing matches `0 3,6,9,12,15,18,21 * * *`.

### Exact command
```
0 3,6,9,12,15,18,21 * * * /usr/local/bin/php /home/<YOUR_CPANEL_USER>/public_html/bin/purge-documents.php >/dev/null 2>&1
```
Replace `<YOUR_CPANEL_USER>` with your actual cPanel account name (the directory
`~/kabaroready/...` becomes `/home/<user>/kabaroready/...` on the server).

## What the schedule means
- **Every 3 hours**, at minutes 00 of hours 3, 6, 9, 12, 15, 18, 21.
- Documents decided today will be purged by the next run at least 72h after the decision.
- Abandoned requests (30 days with no decision) are purged on the same schedule.

## Secrets required in the production `.env`
| var | purpose |
|---|---|
| `KABARO_DOC_DIR` | absolute path to the encrypted document store (outside web root) |
| `KABARO_DOC_KEY` | base64 of 32 random bytes — **required**; purge still runs but can only unlink files it can stat without the key |
| `KABARO_DB_*` | MySQL connection (production) — same env as Stage B |
| `KABARO_CRON_PURGE_SECRET` | (optional for CLI) used only by the HTTP `GET /api/cron/purge?secret=...` endpoint; the CLI script does **not** require it |

## HTTP alternative (instead of CLI cron)
If your host does **not** support CLI crontab or the `php` binary path is unavailable,
the same purge can be triggered over HTTPS:

```
GET https://resume.ph.careers/api/cron/purge?secret=<KABARO_CRON_PURGE_SECRET>
```

A third-party cron service can hit that URL on the same 3-hour schedule. The
`secret` check in `kabaro_cron_purge()` will 403 any request without the matching
shared secret.

## Verify it's working
After adding the cron, SSH in (if available) and run manually once:
```
php /home/<user>/public_html/bin/purge-documents.php
```
You should see `purge ok: 0 documents pending removal` (or a non-zero count if
the dev database has stale rows).
