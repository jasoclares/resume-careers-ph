<?php
/**
 * Kabaro Reviewer CLI — provision a partner-agency reviewer account.
 *
 * ALWAYS generates and PRINTS ONCE: password, base32 TOTP secret, and the
 * otpauth:// URI. After creation the account is status='pending_setup',
 * totp_confirmed=0 — it CANNOT reach the review queue until TOTP is confirmed
 * via the panel enrollment endpoint. There is no CLI shortcut to confirm TOTP.
 *
 * Usage (dev):
 *   php -d extension=pdo_sqlite -d extension=sqlite3 backend/bin/create-reviewer.php \
 *       --agency-id ag-sample --agency-name "Sample Maritime Agency" \
 *       --username reviewer.sam --role reviewer
 *
 * The TOTP secret is encrypted with KABARO_DOC_KEY before storage. Run with
 * KABARO_DOC_KEY set in your environment; without it the script fails closed.
 */

// Web-execution guard: CLI only (defense in depth on a shared docroot).
if (PHP_SAPI !== 'cli') { http_response_code(404); exit("Not found\n"); }

$args = array();
$argv2 = array_slice($argv, 1);
for ($i = 0; $i < count($argv2); $i++) {
  $v = $argv2[$i];
  if (preg_match('/^--(\w[\w-]*)(?:=(.*))?$/', $v, $m)) {
    if (isset($m[2])) { $args[$m[1]] = $m[2]; }
    else { $args[$m[1]] = (isset($argv2[$i + 1]) && !preg_match('/^--/', $argv2[$i + 1])) ? $argv2[++$i] : true; }
  }
}
if (getenv('KABARO_DB_HOST') === false || getenv('KABARO_DB_HOST') === '') putenv('KABARO_DEV_DB=sqlite');
$cfg = $GLOBALS['KABARO_CONFIG'] = require __DIR__ . '/../lib/config.php';
require __DIR__ . '/../lib/logger.php';
require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/verify.php';
require __DIR__ . '/../lib/review.php';
require __DIR__ . '/../lib/auth.php';

$pdo = KabaroAuth::db();
if (!$pdo) { fwrite(STDERR, "DB unavailable — ensure SQLite extensions or MySQL env are configured.\n"); exit(1); }

$agencyId   = isset($args['agency-id']) ? (string) $args['agency-id'] : '';
$agencyName = isset($args['agency-name']) ? (string) $args['agency-name'] : '';
$username   = isset($args['username']) ? (string) $args['username'] : '';
$role       = isset($args['role']) ? (string) $args['role'] : 'reviewer';

if ($agencyId === '' || $username === '') {
  fwrite(STDERR, "Usage: php create-reviewer.php --agency-id <id> [--agency-name <name>] --username <name> [--role reviewer|agency_admin]\n");
  exit(2);
}
if ($agencyName === '') $agencyName = 'Agency ' . $agencyId;

$res = KabaroAuth::createReviewer($pdo, $agencyId, $agencyName, $username, $role);
if (isset($res['error'])) { fwrite(STDERR, "Error: " . $res['error'] . "\n"); exit(1); }

// DELETE THIS BLOCK if any automated handoff is ever needed: nothing here
// can confirm TOTP or reach the queue on the reviewer's behalf.
fwrite(STDOUT, "Reviewer created successfully (NOT yet active — TOTP enrollment required).\n");
fwrite(STDOUT, "─── SAVE THESE NOW — they cannot be recovered ───\n");
fwrite(STDOUT, "Reviewer ID : " . $res['reviewer_id'] . "\n");
fwrite(STDOUT, "Username    : " . $res['username'] . "\n");
fwrite(STDOUT, "Password    : " . $res['password'] . "\n");
fwrite(STDOUT, "TOTP secret : " . $res['secret'] . "\n");
fwrite(STDOUT, "TOTP URI    : " . $res['otpauth'] . "\n");
fwrite(STDOUT, "Agency      : " . $agencyId . "\n");
fwrite(STDOUT, "Status      : pending_setup (login + TOTP confirm required before queue access)\n");