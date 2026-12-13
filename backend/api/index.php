<?php
/**
 * Kabaro Resume Builder — API (single entry point)
 *
 * Routes:
 *   GET    /api/health           → status + db availability
 *   POST   /api/export-pdf       → resume JSON → PDF download
 *   GET    /api/sponsors         → founding sponsors (file-based, no DB)
 *
 * DISABLED (410 Gone): any /api/resumes* path. The resume builder is
 * offline-first — drafts live in the browser (localStorage), no server-side
 * resume storage exists, and the former CRUD handlers were removed outright.
 *
 * Dev:   php -S localhost:8091 backend/router.php
 * Prod:  Apache rewrites ^api/... → api/index.php?p=... (see public/.htaccess)
 */

$KABARO_CONFIG = require __DIR__ . '/../lib/config.php';
require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/resume_db.php';
require __DIR__ . '/../lib/resume_statistics.php';
require __DIR__ . '/../lib/pdf.php';
require __DIR__ . '/../lib/verify.php';
require __DIR__ . '/../lib/review.php';
require __DIR__ . '/../lib/analytics.php';
require __DIR__ . '/../lib/partner.php';
require __DIR__ . '/../lib/logger.php';
require __DIR__ . '/../lib/sponsors.php';

// ── global error handler: log 500-class errors on verification endpoints ────
set_exception_handler(function ($e) {
  $path = isset($_GET['p']) ? (string) $_GET['p'] : (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '');
  if (strpos($path, 'verify/') !== false || strpos($path, 'partner/') !== false) {
    KabaroLogger::verifyInternalError($path, $e->getCode() ?: 500);
  }
  kabaro_json(500, array('error' => 'Internal server error'));
});

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ── Content Security Policy ──────────────────────────────────────────────
// Allow the vendor iframe (configurable) and same-origin framing. Block
// all other cross-site framing. The vendor URL is read from config so that
// production can set it to the real identity vendor's origin.
$cspFrameAncestors = "'self' " . $KABARO_CONFIG['verify_widget_origin'];
header("Content-Security-Policy: default-src 'self'; frame-ancestors $cspFrameAncestors; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self' " . $KABARO_CONFIG['verify_widget_origin']);

header('Access-Control-Allow-Origin: ' . $KABARO_CONFIG['allow_origin']);
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key, Authorization');
header('Access-Control-Expose-Headers: Content-Disposition, Retry-After, X-RateLimit-Remaining');
header('Access-Control-Max-Age: 86400');

// Global OPTIONS fast-path for legacy routes. The sponsors route handles
// its own OPTIONS (strict per-route CORS) further down, so skip it here.
$__earlyPath = isset($_GET['p']) ? (string) $_GET['p'] : '';
if ($__earlyPath === '') {
  $__earlyUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
  $__earlyUri = preg_replace('/\\?.*$/', '', $__earlyUri);
  $__earlyPath = preg_replace('#^/api/?#', '', $__earlyUri);
}
$__earlyPath = rtrim($__earlyPath, '/');
if (strtoupper((string) (isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '')) === 'OPTIONS'
  && $__earlyPath !== 'sponsors') {
  http_response_code(204);
  exit(0);
}

// ── helpers ────────────────────────────────────────────────────────────────

function kabaro_json ($code, $payload) {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit(0);
}

function kabaro_txt ($v, $max) {
  if (!is_scalar($v)) return '';
  $s = (string) $v;
  $s = str_replace(array("\r\n", "\r"), "\n", $s);
  if (strlen($s) > $max) $s = substr($s, 0, $max);
  return $s;
}

function kabaro_body () {
  $raw = file_get_contents('php://input');
  if ($raw === false) $raw = '';
  $limit = (int) $GLOBALS['KABARO_CONFIG']['max_payload_kb'] * 1024;
  if (strlen($raw) > $limit) kabaro_json(413, array('error' => 'Payload too large'));
  if (strlen($raw) === 0) kabaro_json(400, array('error' => 'Empty request body'));
  $data = json_decode($raw, true);
  if (!is_array($data)) kabaro_json(400, array('error' => 'Invalid JSON body'));
  return $data;
}

function kabaro_map_slice ($items, $keys, $maxItems, $maxLen) {
  if (!is_array($items)) return array();
  $out = array();
  $n = min(count($items), $maxItems);
  for ($i = 0; $i < $n; $i++) {
    $src = is_array($items[$i]) ? $items[$i] : array();
    $row = array();
    foreach ($keys as $k) {
      $row[$k] = kabaro_txt(isset($src[$k]) ? $src[$k] : '', $maxLen);
    }
    $out[] = $row;
  }
  return $out;
}

function kabaro_resume_sanitize ($d) {
  $src = is_array($d) ? $d : array();
  $pi  = is_array(isset($src['personalInfo']) ? $src['personalInfo'] : null) ? $src['personalInfo'] : array();

  $skills = array();
  $rawSkills = isset($src['skills']) ? $src['skills'] : array();
  if (is_array($rawSkills)) {
    foreach ($rawSkills as $s) {
      $t = kabaro_txt($s, 200);
      if ($t !== '') {
        $skills[] = $t;
        if (count($skills) >= 100) break;
      }
    }
  }

  return array(
  'verified'    => !empty($src['verified']),   // community check (PII-free flag)
  'attribution' => !empty($src['attribution']), // "Made with KabaroReady" chip (PII-free flag)
    'personalInfo' => array(
      'fullName'    => kabaro_txt(isset($pi['fullName']) ? $pi['fullName'] : '', 200),
      'rank'        => kabaro_txt(isset($pi['rank']) ? $pi['rank'] : '', 200),
      'email'       => kabaro_txt(isset($pi['email']) ? $pi['email'] : '', 200),
      'phone'       => kabaro_txt(isset($pi['phone']) ? $pi['phone'] : '', 200),
      'nationality' => kabaro_txt(isset($pi['nationality']) ? $pi['nationality'] : '', 200),
      'dateOfBirth' => kabaro_txt(isset($pi['dateOfBirth']) ? $pi['dateOfBirth'] : '', 200),
      'address'     => kabaro_txt(isset($pi['address']) ? $pi['address'] : '', 300),
    ),
    'experience' => kabaro_map_slice(isset($src['experience']) ? $src['experience'] : null,
      array('company', 'position', 'vessel', 'duration', 'description'), 40, 800),
    'education'  => kabaro_map_slice(isset($src['education']) ? $src['education'] : null,
      array('school', 'degree', 'year', 'description'), 40, 800),
    'projects'   => kabaro_map_slice(isset($src['projects']) ? $src['projects'] : null,
      array('title', 'link', 'description'), 40, 800),
    'skills'     => $skills,
  );
}

function kabaro_db () {
  return KabaroDb::connect($GLOBALS['KABARO_CONFIG']);
}

// Resumes CRUD has been intentionally removed from the product (offline-first,
// no server-side resume storage). The router calls this before any dispatch.
function kabaro_resumes_disabled () {
  kabaro_json(410, array(
    'error'     => 'Gone — server-side resume storage is disabled in this product.',
    'message'   => 'The resume builder is offline-first: drafts are saved in the browser (localStorage). No account, no server storage.',
  ));
}

// ── handlers ────────────────────────────────────────────────────────────────

function kabaro_health () {
  $cfg = $GLOBALS['KABARO_CONFIG'];
  $dbConfigured = !empty($cfg['db_configured']);
  $dbAvailable  = KabaroDb::available($cfg);
  $resumeDbConfigured = !empty($cfg['resume_db_configured']);
  $resumeDbAvailable = ResumeDb::available($cfg);
  kabaro_json(200, array(
    'ok'             => true,
    'db_configured'  => (bool) $dbConfigured,
    'db'             => $dbAvailable,
    'resume_db_configured' => (bool) $resumeDbConfigured,
    'resume_db'      => $resumeDbAvailable,
    'status'         => 'ok',
    'service'        => 'kabaro-api',
    'verify_mode'    => (string) $cfg['verify_mode'],
    'time'           => date('c'),
  ));
}

function kabaro_resume_statistics () {
  $body = kabaro_body();
  list($ok, $event, $errors) = ResumeStatistics::validate($body);
  if (!$ok) {
    kabaro_json(422, array(
      'error' => 'Invalid resume statistics payload',
      'details' => $errors,
    ));
  }

  $pdo = ResumeDb::connect($GLOBALS['KABARO_CONFIG']);
  if ($pdo === null) {
    kabaro_json(503, array('error' => 'Resume statistics database unavailable'));
  }

  try {
    $eventId = ResumeStatistics::record($pdo, $event);
    kabaro_json(201, array('ok' => true, 'event_id' => $eventId));
  } catch (Throwable $e) {
    error_log('ResumeStatistics: ' . $e->getMessage());
    kabaro_json(500, array('error' => 'Unable to record resume statistics'));
  }
}

function kabaro_export_pdf () {
  $cfg = $GLOBALS['KABARO_CONFIG'];
  $body = kabaro_body();
  $clean = kabaro_resume_sanitize($body);
  $pdf = KabaroPdf::generate($clean, $cfg);
  if ($pdf === false) kabaro_json(500, array('error' => 'PDF generation failed'));
  header('Content-Type: application/pdf');
  header('Content-Disposition: attachment; filename="' . $cfg['pdf_filename'] . '"');
  header('Content-Length: ' . strlen($pdf));
  echo $pdf;
  exit(0);
}

function kabaro_verify_manage () {
  KabaroVerify::manage(kabaro_body());
}

function kabaro_verify_check () {
  KabaroVerify::check(kabaro_body());
}

function kabaro_verify_session () {
  KabaroVerify::sessionStart();
}

function kabaro_verify_complete () {
  KabaroVerify::sessionComplete(kabaro_body());
}

// ── Manual review (Stage A): document upload endpoint ─────────────────────
// Gated to KABARO_VERIFY_MODE=manual — in mock mode this route 404s so the
// existing vendor mock flow stays byte-for-byte untouched.
function kabaro_verify_document_upload () {
  $cfg = $GLOBALS['KABARO_CONFIG'];
  if ((string) $cfg['verify_mode'] !== 'manual') {
    kabaro_json(404, array('error' => 'Not found'));
  }
  if (!KabaroReview::originAllowed($cfg)) {
    KabaroLogger::log('WARN', 'doc_upload_rejected', array('reason' => 'origin'));
    kabaro_json(403, array('error' => 'Forbidden'));
  }
  $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
  list($code, $payload) = KabaroReview::handleUpload(
    isset($_FILES['document']) ? $_FILES['document'] : null,
    $_POST,
    $cfg,
    $ip
  );
    kabaro_json($code, $payload);
}

// ── Manual review (Stage C): seafarer status + appeal + cron purge ───────────

/** GET /api/verify/status?claim=CODE — seafarer polls verification result. */
function kabaro_verify_status () {
  $pdo = kabaro_db();
  if (!$pdo) kabaro_json(503, array('error' => 'No database'));
  $claim = isset($_GET['claim']) ? (string) $_GET['claim'] : '';
  $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
  $res = KabaroVerify::getStatusByClaim($claim, $pdo, $ip);
  if (isset($res['error'])) {
    $code = $res['error'] === 'rate_limited' ? 429 : 404;
    kabaro_json($code, $res);
  }
  kabaro_json(200, $res);
}

/** GET /api/verify/agencies — active partner agencies (id + name) for the
 * Step-2 agency selector. Public catalog, no PII. Uses KabaroReview::pdo() so
 * the agencies table is guaranteed to exist on both drivers. */
function kabaro_verify_agencies () {
  $pdo = KabaroReview::pdo();
  if (!$pdo) kabaro_json(503, array('error' => 'No database'));
  try {
    $st = $pdo->query("SELECT agency_id, name FROM agencies WHERE status = 'active' ORDER BY name ASC");
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
  } catch (Throwable $e) {
    KabaroLogger::log('WARN', 'agencies_catalog_unavailable', array('err' => $e->getMessage()));
    kabaro_json(503, array('error' => 'No agency catalog'));
  }
  kabaro_json(200, array('ok' => true, 'agencies' => $rows));
}

/** POST /api/verify/appeal — seafarer requests second review of a rejection. */
function kabaro_verify_appeal () {
  $pdo = kabaro_db();
  if (!$pdo) kabaro_json(503, array('error' => 'No database'));
  $body = kabaro_body_safe();
  $requestId = isset($body['request_id']) ? (string) $body['request_id'] : '';
  $claim     = isset($body['claim_code'])  ? (string) $body['claim_code']  : '';
  $reason    = isset($body['reason'])      ? (string) $body['reason']      : '';
  $res = KabaroVerify::createAppeal($requestId, $claim, $reason, $pdo);
  kabaro_json($res['ok'] ? 200 : 422, $res);
}

/** GET /api/cron/purge?secret=SECRET — purge expired documents. Secret-gated. */
function kabaro_cron_purge () {
  $secret = isset($_GET['secret']) ? (string) $_GET['secret'] : '';
  if (!hash_equals((string) $GLOBALS['KABARO_CONFIG']['cron_purge_secret'], $secret)) {
    kabaro_json(403, array('error' => 'Forbidden'));
  }
  $pdo  = kabaro_db();
  if (!$pdo) kabaro_json(503, array('error' => 'No database'));
  $dir  = KabaroReview::docDir($GLOBALS['KABARO_CONFIG']);
  if ($dir === null) kabaro_json(503, array('error' => 'No storage dir configured'));
  $count = KabaroReview::purgeExpiredDocuments($pdo, $dir);
  kabaro_json(200, array('purged' => $count));
}

// ── Manual review (Stage B): reviewer decision (in-panel) ─────────────────────
// NOTE: decision POST lives in agency-review/index.php, not here — it requires
// an authenticated reviewer session, which the public API does not carry.



// ── analytics handlers (Stage 4) ─────────────────────────────────────────

/**
 * POST /api/analytics/event — record a PII-free analytics event.
 * Called from the frontend when a user opts in to market-data sharing.
 */
function kabaro_analytics_event ($body = null) {
  if ($body === null) $body = kabaro_body();
  $pdo = kabaro_db();
  if (!$pdo) kabaro_json(503, array('error' => 'Service unavailable'));
  $id = KabaroAnalytics::recordEvent($pdo, $body);
  kabaro_json(201, array('ok' => true, 'event_id' => $id));
}

/**
 * GET /api/insights — public community insights (no API key required).
 * Returns k-anonymized aggregates only.
 */
function kabaro_insights_public () {
  $pdo = kabaro_db();
  if (!$pdo) kabaro_json(503, array('error' => 'Service unavailable'));
  $data = KabaroAnalytics::publicInsights($pdo);
  kabaro_json(200, $data);
}

/**
 * GET /api/sponsors?platform=web|android — file-based, no DB.
 * Strict per-route CORS (not the global allow_origin). Native apps send
 * no browser Origin, so they are unaffected by CORS.
 */
function kabaro_sponsors () {
  $cfg = $GLOBALS['KABARO_CONFIG'];
  $method = strtoupper((string) (isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET'));
  if ($method !== 'GET') kabaro_json(405, array('error' => 'Method not allowed'));

  $origin = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
  // Prod allows ONLY https://resume.ph.careers. Localhost origins are
  // appended in dev mode only (KABARO_DEV_DB=sqlite or KABARO_DEV_MODE).
  // Native apps send no Origin and are unaffected (CORS is browser-only).
  $allowedOrigins = KabaroSponsors::corsOrigins();
  if ($origin !== '') {
    $ok = false;
    foreach ($allowedOrigins as $a) {
      if (rtrim($origin, '/') === $a) { $ok = true; break; }
    }
    if (!$ok) kabaro_json(403, array('error' => 'Forbidden origin'));
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
  }
  header('Access-Control-Allow-Methods: GET, OPTIONS');
  header('Access-Control-Allow-Headers: Content-Type, X-Kabaro-Platform, X-Kabaro-App');
  header('Access-Control-Max-Age: 86400');

  $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
  $retryAfter = 0;
  if (!KabaroSponsors::rateLimitCheck($ip, 'sponsors-read', KabaroSponsors::RL_MAX_READ, $retryAfter)) {
    header('Retry-After: ' . $retryAfter);
    kabaro_json(429, array('error' => 'Rate limited'));
  }

  $platform = isset($_GET['platform']) ? (string) $_GET['platform'] : 'web';
  if ($platform !== 'web' && $platform !== 'android') $platform = 'web';
  $payload = KabaroSponsors::buildPayload($platform, $cfg);
  $isFallback = empty($payload['_ok']);
  unset($payload['_ok'], $payload['_today']);
  $today = KabaroSponsors::manilaToday();
  $etag = '"' . sha1(json_encode($payload) . '|' . $today) . '"';
  header('ETag: ' . $etag);
  $fp = KabaroSponsors::filePath();
  if (is_string($fp)) {
    $mtime = (int) @filemtime($fp);
    if ($mtime > 0) header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
  }
  if ($isFallback) {
    header('Cache-Control: no-store');
  } else {
    header('Cache-Control: public, max-age=300, stale-while-revalidate=86400');
  }
  $noneMatch = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) : '';
  // Normalize both sides (W/ prefix, -gzip suffix) so compressed ETags 304.
  if ($noneMatch !== '' && KabaroSponsors::normalizeEtag($noneMatch) === KabaroSponsors::normalizeEtag($etag)) {
    http_response_code(304);
    exit(0);
  }
  kabaro_json(200, $payload);
}

/**
 * POST /api/analytics/event — extended with aggregate-only sponsor events.
 * Body: {event_type: sponsor_impression|sponsor_click, sponsor_id, slot,
 *        platform: web|android, date}. No user identifiers stored.
 */
function kabaro_sponsor_stat_event ($body = null) {
  $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
  $retryAfter = 0;
  if (!KabaroSponsors::rateLimitCheck($ip, 'sponsors-write', KabaroSponsors::RL_MAX_WRITE, $retryAfter)) {
    header('Retry-After: ' . $retryAfter);
    kabaro_json(429, array('error' => 'Rate limited'));
  }
  if ($body === null) $body = kabaro_body();
  list($ok, $msg) = KabaroSponsors::recordStat($body);
  if (!$ok) kabaro_json(400, array('error' => $msg));
  kabaro_json(201, array('ok' => true));
}

/**
 * GET /api/partner/quota — check remaining quota for a partner.
 * Requires X-API-Key header.
 */
function kabaro_partner_quota () {
  $apiKey = isset($_SERVER['HTTP_X_API_KEY']) ? (string) $_SERVER['HTTP_X_API_KEY'] : '';
  $pdo = kabaro_db();
  if (!$pdo) kabaro_json(503, array('error' => 'Service unavailable'));
  $auth = KabaroPartner::authenticate($pdo, $apiKey);
  if (!$auth['ok']) kabaro_json($auth['code'], array('error' => $auth['error']));
  kabaro_json(200, array(
    'partner_id' => $auth['partner_id'],
    'partner_name' => $auth['partner_name'],
    'quarter' => KabaroPartner::quarterKey(),
    'quota_per_quarter' => $auth['quota_per_quarter'],
    'quota_used' => $auth['quota_used'],
    'quota_remaining' => $auth['quota_remaining'],
  ));
}

/**
 * POST /api/partner/report — generate a k-anonymized partner report.
 * Requires X-API-Key header. Enforces quarterly quota (429 when exceeded).
 * Body: { report_type, filters }
 */
function kabaro_partner_report () {
  $apiKey = isset($_SERVER['HTTP_X_API_KEY']) ? (string) $_SERVER['HTTP_X_API_KEY'] : '';
  $pdo = kabaro_db();
  if (!$pdo) kabaro_json(503, array('error' => 'Service unavailable'));

  // Authenticate
  $auth = KabaroPartner::authenticate($pdo, $apiKey);
  if (!$auth['ok']) kabaro_json($auth['code'], array('error' => $auth['error']));

  // Check quota BEFORE consuming — log both the hit and the exhaustion
  if (!KabaroPartner::hasQuota($pdo, $auth['partner_id'], $auth['quota_per_quarter'])) {
    KabaroLogger::quotaExhausted($auth['partner_id'], KabaroPartner::quarterKey(), $auth['quota_per_quarter']);
    KabaroLogger::partnerRateLimit($auth['partner_id'], KabaroPartner::quarterKey(), $auth['quota_used']);
    header('Retry-After: ' . (strtotime('first day of +1 month') - time()));
    kabaro_json(429, array(
      'error' => 'Quarterly quota exceeded',
      'quarter' => KabaroPartner::quarterKey(),
      'quota_per_quarter' => $auth['quota_per_quarter'],
      'quota_used' => $auth['quota_used'],
      'retry_after' => date('Y-m-d', strtotime('first day of +3 months')),
    ));
  }

  // Parse report request
  $body = kabaro_body_safe();
  $params = array();
  if (is_array($body)) {
    if (isset($body['report_type'])) $params['report_type'] = (string) $body['report_type'];
    if (isset($body['filters']) && is_array($body['filters'])) $params['filters'] = $body['filters'];
  }

  // Generate report (applies k-anonymity)
  $report = KabaroAnalytics::partnerReport($pdo, $params);

  // Consume one query from quota
  KabaroPartner::incrementUsage($pdo, $auth['partner_id']);

  // Return with updated quota
  $report['partner_quota'] = array(
    'quarter' => KabaroPartner::quarterKey(),
    'used' => $auth['quota_used'] + 1,
    'remaining' => max(0, $auth['quota_remaining'] - 1),
    'limit' => $auth['quota_per_quarter'],
  );

  kabaro_json(200, $report);
}

/**
 * Safe body parser — returns array even on empty body (unlike kabaro_body
 * which exits with 400 on empty).
 */
// ── routing ─────────────────────────────────────────────────────────────────

$path = isset($_GET['p']) ? (string) $_GET['p'] : '';
if ($path === '') {
  $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
  $uri = preg_replace('/\?.*$/', '', $uri);
  $path = preg_replace('#^/api/?#', '', $uri);
}
$path   = rtrim($path, '/');
$parts  = ($path === '') ? array() : explode('/', $path);
$method = strtoupper((string) (isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET'));

if ($path === 'health' && $method === 'GET') {
  kabaro_health();
} elseif ($path === 'export-pdf' && $method === 'POST') {
  kabaro_export_pdf();
} elseif ($path === 'verify/manage' && $method === 'POST') {
  kabaro_verify_manage();
} elseif ($path === 'verify/check' && $method === 'POST') {
  kabaro_verify_check();
} elseif ($path === 'verify/session' && $method === 'POST') {
  kabaro_verify_session();
} elseif ($path === 'verify/complete' && $method === 'POST') {
  kabaro_verify_complete();
} elseif ($path === 'verify/document' && $method === 'POST') {
  kabaro_verify_document_upload();
} elseif ($path === 'verify/status' && $method === 'GET') {
  kabaro_verify_status();
} elseif ($path === 'verify/agencies' && $method === 'GET') {
  kabaro_verify_agencies();
} elseif ($path === 'verify/appeal' && $method === 'POST') {
  kabaro_verify_appeal();
} elseif ($path === 'cron/purge' && $method === 'GET') {
  kabaro_cron_purge();
} elseif ($path === 'analytics/event' && $method === 'POST') {
  // Sponsor aggregate counters share this endpoint; market-data events
  // keep the legacy DB path. Peek at event_type without consuming body twice.
  $peek = kabaro_body_safe();
  if (isset($peek['event_type']) && ($peek['event_type'] === 'sponsor_impression' || $peek['event_type'] === 'sponsor_click')) {
    kabaro_sponsor_stat_event($peek);
  }
  kabaro_analytics_event($peek);
} elseif ($path === 'resume-statistics' && $method === 'POST') {
  kabaro_resume_statistics();
} elseif ($path === 'sponsors' && ($method === 'GET' || $method === 'OPTIONS')) {
  if ($method === 'OPTIONS') {
    $origin = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
    $allowedOrigins = KabaroSponsors::corsOrigins();
    $ok = false;
    foreach ($allowedOrigins as $a) {
      if (rtrim($origin, '/') === $a) { $ok = true; break; }
    }
    if ($origin !== '' && !$ok) {
      header('Access-Control-Allow-Methods: GET, OPTIONS');
      http_response_code(403);
      exit(0);
    }
    if ($origin !== '') {
      header('Access-Control-Allow-Origin: ' . $origin);
      header('Vary: Origin');
    }
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Kabaro-Platform, X-Kabaro-App');
    header('Access-Control-Max-Age: 86400');
    http_response_code(204);
    exit(0);
  }
  kabaro_sponsors();
} elseif ($path === 'insights' && $method === 'GET') {
  kabaro_insights_public();
} elseif ($path === 'partner/quota' && $method === 'GET') {
  kabaro_partner_quota();
} elseif ($path === 'partner/report' && $method === 'POST') {
  kabaro_partner_report();
} elseif (count($parts) >= 1 && $parts[0] === 'resumes') {
  // Intentionally removed: offline-first product stores nothing server-side.
  kabaro_resumes_disabled();
} else {
  kabaro_json(404, array('error' => 'Not found', 'path' => $path));
}

// ── safe body parser ──────────────────────────────────────────────────────
// Returns array even on empty body (unlike kabaro_body which exits 400).
function kabaro_body_safe () {
  $raw = file_get_contents('php://input');
  if (empty($raw)) return array();
  $data = json_decode($raw, true);
  return is_array($data) ? $data : array();
}
