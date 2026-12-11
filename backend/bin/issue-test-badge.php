<?php
/**
 * Dev/test utility — mints a "Verified" badge directly in the registry and
 * prints the ONE-TIME recovery code to STDOUT (mirrors the one-time display
 * in the real flow). NEVER exposed over HTTP; used by tests and by the
 * Stage 2 manual/test badge preview.
 *
 * Usage:
 *   php backend/bin/issue-test-badge.php \
 *     [--rankClass=Chief_Mate] [--countryBucket=PH] [--expBucket=10-19y] \
 *     [--certs=STCW,COC] [--expired] [--expires="YYYY-MM-DD HH:MM:SS"] [--days=730]
 *
 * Emits one JSON line: {"badge_id","recovery_code","expires_at","mode"}.
 */

// Web-execution guard: CLI only. NEVER exposed over HTTP.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit("Not found\n"); }

$config = require __DIR__ . '/../lib/config.php';
$GLOBALS['KABARO_CONFIG'] = $config;
putenv('KABARO_DEV_DB=sqlite'); // dev tool: allow SQLite fallback when no MySQL configured
require __DIR__ . '/../lib/verify.php';

// ── arg parsing ─────────────────────────────────────────────────────────────
$args = array();
foreach ($argv as $a) {
  if ($a === $argv[0]) continue;
  $parts = explode('=', $a, 2);
  $args[$parts[0]] = count($parts) > 1 ? $parts[1] : '1';
}
$rankClass   = isset($args['--rankClass'])   ? (string) $args['--rankClass']   : 'Chief_Mate';
$countryBucket = isset($args['--countryBucket']) ? (string) $args['--countryBucket'] : 'PH';
$expBucket   = isset($args['--expBucket'])   ? (string) $args['--expBucket']   : '10-19y';
$certs       = isset($args['--certs'])       ? (string) $args['--certs']       : 'STCW';
$certIds     = array();
foreach (explode(',', $certs) as $c) { $c = trim($c); if ($c !== '') $certIds[] = $c; }

$now = time();
if (isset($args['--expired'])) {
  $expires = $now - 86400;                      // 1 day in the past
  $mode = 'expired';
} elseif (isset($args['--expires'])) {
  $expires = (int) strtotime((string) $args['--expires']);
  $mode = 'custom';
} else {
  $days = (int) (isset($args['--days']) ? $args['--days'] : '730');
  $expires = $now + ($days * 86400);
  $mode = 'normal';
}

function kabaro_uuid4 () {
  $b = random_bytes(16);
  $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
  $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
  return sprintf(
    '%s-%s-%s-%s-%s',
    bin2hex(substr($b, 0, 4)), bin2hex(substr($b, 4, 2)),
    bin2hex(substr($b, 6, 2)), bin2hex(substr($b, 8, 2)),
    bin2hex(substr($b, 10, 6))
  );
}

$pdo = KabaroVerify::pdo();
if (!$pdo) {
  echo json_encode(array('error' => 'No database available (MySQL not configured and SQLite dev fallback unavailable).'));
  exit(1);
}

$badgeId   = kabaro_uuid4();
$requestId = kabaro_uuid4();
$code      = KabaroVerify::recoveryGenerate();
$hash      = KabaroVerify::recoveryHash($code);
$meta      = json_encode(array(
  'rankClass'     => $rankClass,
  'countryBucket' => $countryBucket,
  'expBucket'     => $expBucket,
  'certClassIds'  => $certIds,
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$expiresSql = gmdate('Y-m-d H:i:s', $expires);
$nowSql     = gmdate('Y-m-d H:i:s', $now);
$audit      = json_encode(array(
  'verifier_id'     => 'dev-cli',
  'vendor_reference'=> 'dev-manual',
  'method'          => 'file_import',
  'reviewed_at'     => $nowSql,
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

try {
  $st = $pdo->prepare('INSERT INTO verification_requests (request_id, status, expires_at, audit_only) VALUES (?, ?, ?, ?)');
  $st->execute(array($requestId, 'confirmed', $expiresSql, $audit));
  $st = $pdo->prepare('INSERT INTO verified_badges (badge_id, recovery_code_hash, issued_at, expires_at, status, meta) VALUES (?, ?, ?, ?, ?, ?)');
  $st->execute(array($badgeId, $hash, $nowSql, $expiresSql, 'active', $meta));
} catch (Throwable $e) {
  echo json_encode(array('error' => 'Insert failed: ' . $e->getMessage()));
  exit(1);
}

echo json_encode(array(
  'badge_id'      => $badgeId,
  'recovery_code' => $code,
  'expires_at'    => $expiresSql,
  'mode'          => $mode,
)) . PHP_EOL;