# Kabaro Founding Sponsors — Android Integration Spec

Audience: Android developer who has never seen the web repo.
Goal: render the same 3 Founding Sponsor slots from one server source of
truth, with no app-store re-release needed to change sponsors.

## 1. Source of truth

* Server file: `<docroot>/sponsors-data/sponsors.json` (cPanel File Manager).
* Endpoint: `GET https://resume.kabaro.app/api/sponsors?platform=android`
* `?platform=web` serves the website. Server pre-filters by `status`,
  `startDate`/`endDate` (UTC YYYY-MM-DD), and `platforms`.
* Never hardcode sponsors in the APK. Ship only placeholders.

## 2. API contract

Request:
```
GET /api/sponsors?platform=android
X-Kabaro-Platform: android
X-Kabaro-App: com.kabaro.ready/1.2.3
```
Timeouts: connect 8s, read 12s. One retry on IOException/5xx only.
Rate limit ~120 req/min/IP; respect Retry-After on 429.

Response 200 (always exactly `slots` entries, sorted by slot):
```json
{
  "version": 1, "updatedAt": "2026-10-15T00:00:00Z",
  "slots": 3, "openSlots": 2,
  "sponsors": [
    { "id": "manning-acme-01", "slot": 1, "name": "Acme Manning Agency",
      "logoUrl": "https://resume.kabaro.app/sponsors/acme-manning.png",
      "linkUrl": "https://acme-manning.example.com/jobs",
      "tagline": "Hiring deck crew for bulk carriers",
      "credential": "DMW License No. XXX-XXXX", "order": 1 },
    { "id": "slot-2-empty", "slot": 2, "name": "", "logoUrl": "", "linkUrl": "", "tagline": "", "order": 2 },
    { "id": "slot-3-empty", "slot": 3, "name": "", "logoUrl": "", "linkUrl": "", "tagline": "", "order": 3 }
  ]
}
```
Empty shape = name == "". openSlots drives scarcity text (0 = waitlist copy).
Errors: 403 bad browser Origin (native unaffected), 405 non-GET, 429 limited.

Cache headers to honor:
```
Cache-Control: public, max-age=300, stale-while-revalidate=86400
ETag: "<sha1>" / Last-Modified: <mtime>
```
Send If-None-Match; 304 = keep current data.

## 3. Client caching (offline ships need this)

1. OkHttp disk cache 10 MB respecting headers above.
2. Persist last-good payload (fetchedAt + payload), TTL 24h.
3. Show cached instantly, refresh in background (SWR). Offline + cached =
   stale cards; offline + never-fetched = 3 placeholders.

## 4. Rendering

* Title: "Founding Sponsors" (never "Advertisement").
* 3-col grid on tablets, single column under ~360dp.
* Filled card: logo centerInside 4:3 (Coil/Glide disk cache), name, tagline,
  credential + shield icon when present, Sponsored pill (11sp uppercase),
  visible domain (host of linkUrl).
* Empty card: dashed border, + icon, "Your logo here" + "Slot 0X",
  tap opens inquiry mailto below.
* Loading: 3 skeleton shimmer cards (static when reduced-motion).
* CTA: mailto:support@kabaro.app?subject=Becoming%20a%20Founding%20Sponsor

## 5. Link handling

* Validate https:// + host before launch. Never launch http:/javascript:.
* CustomTabsIntent (visible URL, share enabled), fallback ACTION_VIEW.
* mailto: via ACTION_SENDTO.

## 6. Disclosure + Play policy

* Sponsored label per filled slot; credential (DMW/MARINA) when present.
* No "guaranteed hiring" claims. No ad SDKs, pixels, or Advertising ID.

## 7. Design tokens (match web)

green #8DC63F, green-dark #6FA82E, ink #1A2010, pine #2C4416,
paper #F4F9EE, card #FFFFFF, border #E3EDDA, text-dim #37414D,
pill-bg #EEF3E8, pill-text #4A5A3A. Radii 12/16/50dp.
Font Poppins Medium/SemiBold (system sans fallback). Spacing 8/12/16/24dp.
Web section bg linear-gradient(#1A2010 -> #2C4416); Android: flat #2C4416.

## 8. Analytics

```
POST /api/analytics/event
{ "event_type": "sponsor_impression" | "sponsor_click",
  "sponsor_id": "<id>", "slot": 1, "platform": "android", "date": "2026-10-15" }
```
201 ok. Impression once per sponsor per day; click fire-and-forget.
No device/user IDs. Ignore network failures silently.

## 9. CORS note

CORS is browser-only. Native OkHttp sends no Origin and is unaffected by
the allowlist. X-Kabaro-Platform is a stats hint, not auth. Protection is
per-IP rate limiting, not APK secrets.

## 10. Test checklist

0/1/2/3 active; expired -> empty; paused -> empty; broken logo -> fallback;
non-https never launched; offline first-launch placeholders; offline cached
last-good; slow 2G skeletons; 304 fast path; 360dp no h-scroll; dark mode;
TalkBack "Sponsored: {name}, {tagline}, opens {host}"; rotation.

