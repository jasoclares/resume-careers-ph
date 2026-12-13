# Resume PH Careers — PHP Backend

A dependency-light PHP API behind the Vue resume builder. The active frontend
uses browser-side PDF generation and calls `/api/analytics/event` for consented
analytics. The backend also exposes optional sponsor and server-PDF endpoints.
The resume builder remains offline-first: drafts are auto-saved in browser
localStorage, with no account or server-side resume storage.

## Endpoints

| Method | Path                | Description                                   |
|--------|---------------------|-----------------------------------------------|
| GET    | `/api/health`       | Status + whether the DB is configured         |
| POST   | `/api/export-pdf`   | Optional server-side PDF endpoint             |
| POST   | `/api/analytics/event` | Consent-aware analytics/sponsor counters   |
| GET    | `/api/sponsors`     | File-based sponsor payload                    |
| POST   | `/api/resume-statistics` | Anonymous generalized resume download statistics |

> **Experimental (not used by the frontend):** `resumes` routes return `410 Gone`
> because the product is offline-first. Do not delete `lib/db.php`: active
> analytics uses it. `backend/schema.sql` is only a verification-specific
> migration and is not required for active analytics.

### Resume statistics

`POST /api/resume-statistics` accepts only the approved generalized categories
and writes one row to `resume_statistics` in the dedicated Resume PH Careers
database. Configure `RESUME_DB_*` separately from `KABARO_DB_*`.

Import `backend/migrations/resume_statistics.sql` through phpMyAdmin into the
dedicated `RESUME_DB_NAME` database. The migration is repeatable and does not
alter or drop existing tables.

---

## Verified badge — Stage 1 (data layer + manage endpoint)

Approved design (see Verified-Badge-Proposal-Legal-Review.docx). PII-free by
construction: no document bytes, no raw ID numbers, no contact data anywhere.

### Verification migration (`backend/schema.sql`)

This file contains `ALTER TABLE verification_requests` statements and assumes
the base `verification_requests` table already exists. It is not a complete
base schema and is not required for active analytics.
- `verified_badges`: `badge_id` (UUID), `recovery_code_hash` (SHA-256 of the
  one-time code — plaintext never stored), `issued_at`, `expires_at`,
  `status` (`active|revoked`), `meta` JSON restricted to
  `{rankClass, countryBucket, expBucket, certClassIds}`.
- `verification_requests`: transient — `status`, `expires_at`, `audit_only`
  JSON restricted to `{verifier_id, vendor_reference, method, reviewed_at}`.
  No BLOB/LONGTEXT column exists, so no document bytes or ID numbers can be held.

### Endpoint
| Method | Path | Body | Result |
|---|---|---|---|
| POST | `/api/verify/manage` | `{"action":"revoke"\|"delete_data","recovery_code":"…"}` | `{"ok":true,"action":…}` or identical `{"ok":false,"error":"invalid_request"}` for malformed / unknown / expired / already-used codes |

- **Constant-time:** every request runs exactly one `hash_equals()` against the
  matched row's digest or a fixed 64-char sentinel — malformed, unknown and
  expired codes are indistinguishable by latency or response body.
- **Rate limiting:** per-IP, sliding 60s window (5 attempts), then exponential
  backoff (30s → 60s → … capped at 1h). Exhaustion returns `429` with a
  `Retry-After` header and `{"ok":false,"error":"rate_limited"}`.
- **Single-use:** a successful `revoke` sets `status='revoked'`, nulls the
  code hash and wipes `meta`; a successful `delete_data` removes the row.
  Either way the code no longer resolves.
- Going forward: if MySQL is not configured, dev (`backend/router.php`) falls
  back to a SQLite file under `backend/.data/` (gitignored). Production
  (Apache/cPanel) never sets the dev flag and **requires MySQL**.

### Dev-only helper (NOT exposed over HTTP)
```
php backend/bin/issue-test-badge.php [--rankClass=Chief_Mate] [--countryBucket=PH]
    [--expBucket=10-19y] [--certs=STCW,COC] [--expires="YYYY-MM-DD HH:MM:SS"] [--expired]
```
Mints a badge + verification request and prints the one-time recovery code to
stdout (mirrors the one-time display in the real flow). Run without MySQL via
the same SQLite fallback. Requires `-d extension=pdo_sqlite` when SQLite is used.

### Test suite
```
php backend/tests/inspect_db.php          # dump registry state (ground truth)
powershell -File backend\tests\stage1_test.ps1   # full HTTP acceptance run
```

---

## Verified badge — Stage 2 (passive badge chip + header entry point)

Frontend + PDF surface only; still no vendor, no consent screens (Stage 3), no
accounts. The anonymous resume builder flow is untouched.

### What was added
- **`POST /api/verify/check`** (`backend/lib/verify.php::check`) — resolves
  whether a recovery code belongs to a currently-valid badge. Same hardening as
  `manage`: per-IP rate limit (separate bucket: 5 attempts/60s, then exp.
  backoff), constant-time `hash_equals`, and one identical positive-shape
  envelope `{ok:true, verified:false}` for expired/unknown/malformed/revoked —
  callers cannot distinguish failure reasons. Never mutates state.
- **`KabaroPdf::generate($data, $cfg, $debug=false)`** — renders the passive
  chip "✓ Verified seafarer — credentials confirmed" (green rounded pill,
  centered under the rank) when the export payload carries `verified:true`.
  The `$debug` flag (test-only) disables subsetting/compression so automated
  tests can assert the text; production never passes it.
- **`kabaro_resume_sanitize`** passes a PII-free boolean `verified` flag into
  the PDF pipeline.
- **`ResumePreview.vue`** — passive green chip under the rank line, only when
  `verified` prop is true.
- **`ResumeBuilderComponent.vue`** — slim, visually-secondary header pill
  "Optional: Get a Verified badge" (becomes the green confirmed chip when
  active), opening a code-entry dialog. On success the code is stored locally
  (`kabaro:badge:code`) and silently re-validated on every page load; if the
  badge was revoked/expired/removed server-side, the chip disappears and the
  stale local code is dropped. The `verified` flag rides along with the
  export payload so the PDF gets the chip.

### Test suite (Stage 2)
```
php backend/tests/stage2_pdf_test.php             # badge text present in verified PDF, absent otherwise
powershell -File backend\tests\stage2_http_test.ps1   # check endpoint + rate limit + guard
```

---

## Analytics + Partner API — Stage 4 (privacy-safe workforce analytics)

### k-Anonymity (k >= 10)
Every aggregated report enforces a minimum cohort size of k=10. Cells with fewer
than 10 contributing profiles are **suppressed** (returned as `null`, never as
zero or the real count). Surviving counts are binned to the nearest 10.

Verified by the seeder: 3-event buckets are suppressed, 11-event buckets are
visible. No individual record can be reverse-engineered from any released cell.

### Schema
- `analytics_events` — PII-free operational store. Only derived buckets:
  `rank_class`, `country_bucket`, `exp_bucket`, `vessel_type`. No name, email,
  address, document, or cert-number columns exist.
- `partner_keys` — API keys stored ONLY as SHA-256 hashes (plaintext shown once
  at creation). Default 100 queries/quarter, configurable.
- `partner_quota_usage` — one row per partner per quarter, tracks query count.

### Endpoints
| Method | Path | Auth | Description |
|---|---|---|---|
| POST | `/api/analytics/event` | none | Record a PII-free event (called when user opts in to market-data sharing) |
| GET | `/api/insights` | none | Public community insights (k-anonymized, 90-day window) |
| GET | `/api/partner/quota` | `X-API-Key` | Check remaining quarterly quota |
| POST | `/api/partner/report` | `X-API-Key` | Generate a k-anonymized report (consumes one query; 429 when exhausted) |

### Report types
- `rank_availability` — count per rank class (default)
- `sea_time_by_vessel` — count per vessel_type|exp_bucket
- `promotion_timeline` — rank class distribution per month

---

## Staging Readiness — Stage 5 (logging, seeding, env template)

### QA Data Seeder
```bash
php -d extension=pdo_sqlite -d extension=sqlite3 backend/bin/seed-staging.php
```
Generates 63 synthetic `analytics_events` records (derived buckets only — no PII),
creates a test partner API key (printed once), and pre-seeds 3/5 quota slots so
you can test the 429 rate-limit response immediately.

### File-based Logger (`backend/lib/logger.php`)
Critical events are logged to `backend/.data/logs/YYYY-MM-DD.log` (JSON lines):
- `vendor_hmac_mismatch` — HMAC token mismatch on `/api/verify/complete`
- `partner_rate_limit` — 429 response returned to a partner
- `quota_exhausted` — partner hit their quarterly limit
- `verify_internal_error` — 500-class error on a verification endpoint

**PII-safe by design:** raw request payloads are NEVER logged. Only sanitized
event types, timestamps, truncated IDs, and error codes.

### Environment Template
`backend/.env.example` documents every environment variable for production:
- `KABARO_VERIFY_MODE` (mock/sandbox/live)
- `KABARO_VERIFY_WIDGET_URL` + `KABARO_VERIFY_WIDGET_ORIGIN` (vendor iframe CSP)
- `KABARO_K_MIN`, `KABARO_BIN_SIZE` (k-anonymity tuning)
- `KABARO_PARTNER_QUOTA` (default queries per partner per quarter)
- `KABARO_LOG_LEVEL` (DEBUG/INFO/WARN/ERROR)

### Security Headers & CORS
- `Access-Control-Allow-Origin` — respects `KABARO_CORS_ORIGIN` env var
- `X-Frame-Options: SAMEORIGIN` + `Content-Security-Policy` — allows the vendor
  iframe (configurable origin) and blocks unauthorized framing
- `Referrer-Policy: strict-origin-when-cross-origin`
- `X-Content-Type-Options: nosniff`
- `Access-Control-Allow-Headers` includes `X-API-Key` and `Authorization`

---

## Development (Windows)

Requirements: PHP 8+ (already installed — `C:\php\php-8.4.7...`).

1. **Start the PHP backend** (terminal A):
   ```bash
   npm run backend:dev
   # → php -S localhost:8091 backend/router.php
   ```
2. **Start the Vue frontend** (terminal B):
   ```bash
   npm run dev
   # → http://localhost:3000  (Vite proxies /api/* → localhost:8091)
   ```
   Open http://localhost:3000/resume-builder → fill the form → **Download as PDF**.
   The active frontend generates the PDF in the browser. PHP analytics requests
   are proxied through `/api/*` when the database is configured.

### Optional: enable MySQL in dev
1. Create the database and user through your local MySQL/cPanel tooling.
2. Set env vars:
   ```bash
   set KABARO_DB_HOST=localhost
   set KABARO_DB_NAME=kabaro_resume
   set KABARO_DB_USER=root
   set KABARO_DB_PASS=yourpassword
   npm run backend:dev
   ```
   The active analytics tables are created automatically by
   `KabaroDb::ensureSchema()` when a database connection is available.
   `backend/schema.sql` is a verification-specific migration and assumes
   `verification_requests` already exists; it is not the analytics schema.

---

## Production (cPanel)

1. `npm run deploy:zip` — builds the frontend, merges it with the PHP backend,
   and writes **`kabaro-resume-deploy.zip`** in the project root.
2. cPanel → **File Manager** → open the **document root of `resume.ph.careers`**.
3. Upload the zip → **Extract**. Confirm `index.html`, `.htaccess`, `assets/`,
   `api/`, `lib/` and `vendor/` all land directly in that folder.
4. cPanel → **MultiPHP Manager** — set the folder to a supported PHP version
   (7.4+ or 8.x fine).
5. **MySQL (required for active analytics):**
   - cPanel → **MySQL® Databases** → create the database and user.
   - Use phpMyAdmin only for database inspection/imports that the owner
     explicitly requires. Active analytics tables are created automatically
     by `KabaroDb::ensureSchema()` when `KABARO_DB_*` is configured.
   - Set `KABARO_DB_*` through cPanel environment settings or a protected
     `.env` file in the deployed document root. Do not hardcode credentials.
   - cPanel → **Cron Jobs** not needed for the active analytics flow.
6. Visit `https://resume.ph.careers/api/health` — you should see
   `{"status":"ok",...}`.

### How the API is routed in production
`.htaccess` (in the same folder) sends `/api/*` → `api/index.php?p=…`.
The PHP files are executed natively by cPanel — no Node, no Passenger, no extra
processes needed.

### PHP permissions (if the API returns 500/403)
Files must be readable: set directories `755` and files `644` (defaults on
File Manager uploads are usually fine).

### Troubleshooting
- `/api/health` → `"db": false` → you didn’t configure MySQL; PDF export still works.
- PDF button downloads via fallback → check PHP error logs in cPanel →
  **Errors** → **Configure error logs**; the API logs `KabaroPdf: …` lines.
- If TCPDF fonts fail, `lib/pdf.php` automatically falls back to core Helvetica.