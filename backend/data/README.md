# Sponsors data — prod layout + local dev

## Production: KABARO_SPONSORS_DIR MUST be set

In production, `KABARO_SPONSORS_DIR` **MUST** be set to an absolute path
under the hosting account's home directory — **never inside any web-served
folder** (not the docroot, not `public_html`, not a subdomain folder).
Example: `KABARO_SPONSORS_DIR=/home/<user>/kabaro-sponsors-data`.
Set it via cPanel environment settings or a `.env` file at the docroot
(see `backend/lib/config.php` — real OS env wins, then `.env`, then default).
There is a code default (parent of docroot) only as a last resort; do not
rely on it — set the variable explicitly.

Verify it is not web-reachable: visiting
`https://resume.ph.careers/../kabaro-sponsors-data/sponsors.json` or any
`/sponsors-data/` URL **must return 404** (raw JSON is also blocked by the
`.htaccess` `sponsors-data` rule as defense in depth).

## Production layout (cPanel)

```
/home/<user>/kabaro-sponsors-data/      <- OUTSIDE web root (700)
  sponsors.json                          (600, edited in File Manager)
  sponsor-stats-YYYY-MM-DD.json          (auto-created counters, 600)
  ratelimit/*.json                       (short-lived hashed keys, auto TTL)

/home/<user>/public_html/ (docroot)
  index.html, assets/, api/, lib/, vendor/
  sponsors/*.png|webp|svg|jpg            (644, logos — must be web-served)
```

* `KABARO_PUBLIC_BASE_URL`: e.g. `https://resume.ph.careers`. Absolute
  `logoUrl` in API output. Never from `Host:`. Default is the prod URL.
* Deploy zip never contains `sponsors-data/` nor `dist/sponsors/`
  (see `scripts/build-deploy.mjs` guards). Server logos are never touched.

## Local dev (dev-only fallback)

* `sponsors.example.json` — committed FAKE template (`example.com`,
  `FAKE-LICENSE`). Validator FAILS non-example files with such values.
* `sponsors.json` — gitignored dev copy. The `backend/data/sponsors.json`
  fallback is **dev-only**: it is used only when `KABARO_DEV_DB=sqlite`
  (set by `backend/router.php`) or `KABARO_DEV_MODE=1/true`. In prod the
  fallback is disabled — missing file serves 3 empty slots + `no-store`.
* CORS localhost origins (`:3000`, `:8091`) are likewise dev-only. Prod
  allows only `https://resume.ph.careers` (native apps send no Origin).

## Privacy page line (paste-ready)

"Sponsor statistics are aggregate counts only (impressions and clicks per
sponsor, per day, per platform). They contain no personal data and cannot
identify you."

## K_MIN note

`config.php` default `K_MIN=10`, but `KabaroAnalytics::K_MIN = 50`
hardcoded is the real enforced value for market-data/partner reports.
Sponsor counters intentionally BYPASS k-anonymity: exact per-sponsor
per-day per-platform counts, PII-free by construction.

## Production deploy checklist (cPanel)

### 1. Data directory (outside web root)
- [ ] Create `~/kabaro-sponsors-data/` (outside `public_html/`, not web-reachable)
- [ ] Set permissions to `700` (owner only)
- [ ] Upload `sponsors.json` with real sponsor data (not `example.com`/`FAKE-LICENSE` values — the validator rejects those)
- [ ] Set `sponsors.json` permissions to `600`

### 2. Environment variables
- [ ] Set `KABARO_SPONSORS_DIR=/home/<user>/kabaro-sponsors-data` via cPanel Environment Variables or `.env` at docroot
- [ ] Set `KABARO_PUBLIC_BASE_URL=https://resume.ph.careers` (must start with `https://`)
- [ ] Optional: `KABARO_LOG_LEVEL=INFO` (default), `KABARO_DEV_MODE` must NOT be set in prod

### 3. `.htaccess` protections (docroot)
- [ ] Deny direct access to `sponsors-data/` if leaked (defense in depth)
- [ ] Ensure `api/`, `lib/`, `vendor/` are not directly browsable
- [ ] Ensure `<docroot>/sponsors/` logo directory is served (not blocked)

### 4. Logo files (inside docroot)
- [ ] Place sponsor logos at `<docroot>/sponsors/` (e.g. `public_html/sponsors/`)
- [ ] Set logo file permissions to `644`
- [ ] Set `sponsors/` directory permissions to `755`
- [ ] Verify logo URLs in `sponsors.json` match `/sponsors/<file>.png|webp|svg|jpg` pattern

### 5. Build zip
- [ ] Run `scripts/build-deploy.mjs` — confirms `sponsors-data/` and `dist/sponsors/` are stripped from the zip
- [ ] Verify the zip does NOT contain `sponsors-data/` directory
- [ ] Verify server logos under `sponsors/` are NOT stripped (they stay in the zip)

### 6. Upload & extract
- [ ] Upload zip to docroot, extract, remove zip file from server
- [ ] Verify `sponsors-data/` does NOT exist anywhere under the docroot
- [ ] Verify `~/kabaro-sponsors-data/sponsors.json` is readable by the web server user

### 7. Browser checks (after deploy)
- [ ] `https://resume.ph.careers/api/sponsors?platform=web` → 200, valid JSON, `Cache-Control: public, max-age=300`
- [ ] `https://resume.ph.careers/api/sponsors?platform=android` → 200, valid JSON
- [ ] `https://resume.ph.careers/../kabaro-sponsors-data/sponsors.json` → 404 (data dir not web-reachable)
- [ ] `https://resume.ph.careers/sponsors/<logo>.png` → 200 (logo serves correctly)
- [ ] CORS: `Origin: https://resume.ph.careers` allowed; `Origin: https://evil.test` → 403
- [ ] Conditional request: `If-None-Match` with the returned ETag → 304

### 8. Staging first
- [ ] Deploy to a staging subdomain first; repeat all browser checks above
- [ ] Confirm `KABARO_SPONSORS_DIR` points to a staging data directory, not production

### 9. LVE warning
- [ ] If using cPanel with LVE (Lightweight Virtualized Environment), ensure the entry process limit is sufficient for expected traffic. The rate limiter uses file-based counters (`flock`) which can be slower under heavy concurrent load on LVE-restricted accounts.
