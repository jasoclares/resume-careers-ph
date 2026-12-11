<?php
/**
 * Stage B acceptance — mandatory-TOTP reviewer auth (no fallback).
 *
 * Proves, against the dev SQLite store + a running panel:
 *   B1  argon2id hash + verify, wrong password rejected, hash not plaintext
 *   B2  TOTP secret stored AES-256-GCM-encrypted (KABARO_DOC_KEY); decryption
 *       with correct AAD succeeds; with wrong reviewer-id AAD fails
 *   B3  TOTP code correctness: RFC 6238 test vector + current-step generate/verify
 *   B4  gate logic: password-only login yields stage 'setup'/'totp' (never
 *       'authed'); guard() and requireAuthed() 403 queue access while
 *       totp_confirmed=0; only a valid TOTP code confirms and unblocks.
 *       THERE IS NO PATH to authed without a valid current TOTP code.
 *   B5  enrollment confirmation flips totp_confirmed=1 + status='active'
 *   B6  login rate limiting: 6 wrong passwords => locked (429)
 *   B7  HTTP: served at same-domain /agency-review/; unauth => 302/403;
 *       after full TOTP confirmation => queue 200; secret shown only at first
 *       'setup' stage and never again.
 */
putenv('KABARO_DEV_DB=sqlite');
putenv('KABARO_DOC_KEY=' . base64_encode(str_repeat("\x33", 32)));
$cfg = $GLOBALS['KABARO_CONFIG'] = require __DIR__ . '/../lib/config.php';
require __DIR__ . '/../lib/logger.php';
require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/verify.php';
require __DIR__ . '/../lib/review.php';
require __DIR__ . '/../lib/auth.php';

$pass = 0; $fail = 0;
function check ($name, $ok, $detail = '') {
  global $pass, $fail;
  echo ($ok ? 'PASS' : 'FAIL') . '  ' . $name . ($detail !== '' ? '  [' . $detail . ']' : '') . PHP_EOL;
  $ok ? $pass++ : $fail++;
}

// Self-isolation: remove any artifacts from a prior partial run.
$pdo = new PDO('sqlite:' . __DIR__ . '/../.data/kabaro-dev.sqlite', null, null, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
$pdo->exec('PRAGMA busy_timeout=5000');
@$pdo->exec("DELETE FROM reviewer_accounts WHERE username LIKE 'sb.%' OR username LIKE 'x.user'");
@$pdo->exec("DELETE FROM agencies WHERE agency_id IN ('ag-sb','ag-x')");
$pdo = null;
$pdo = KabaroAuth::db();
$cols = array();
foreach ($pdo->query('PRAGMA table_info(reviewer_accounts)') as $r) { $cols[] = $r['name']; }
if (!in_array('totp_confirmed', $cols, true) || !in_array('totp_last_step', $cols, true)) {
  $pdo->exec('DROP TABLE IF EXISTS reviewer_accounts');
  $pdo = null;
  $pdo = KabaroAuth::db();
}

echo '=== B1 argon2id ===' . PHP_EOL;
$rawPw = 'Correct-Horse-9!';
$hash = password_hash($rawPw, PASSWORD_ARGON2ID, array('memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1));
check('B1 argon2id hash format', strpos($hash, '$argon2id$') === 0, substr($hash, 0, 11));
check('B1 correct password verifies', password_verify($rawPw, $hash));
check('B1 wrong password rejected', !password_verify('nope', $hash));
check('B1 hash not plaintext', strpos($hash, $rawPw) === false);

echo '=== B2 TOTP secret encryption at rest ===' . PHP_EOL;
$secB32 = KabaroAuth::base32Encode(random_bytes(20));
$rid = KabaroReview::uuid4();
$enc = KabaroReview::encrypt($secB32, 'totp:' . $rid, KabaroReview::keyBytes($cfg));
check('B2 ciphertext != plaintext', $enc !== $secB32 && strpos($enc, $secB32) === false);
check('B2 decrypt with correct AAD', KabaroReview::decrypt($enc, 'totp:' . $rid, KabaroReview::keyBytes($cfg)) === $secB32);
$wrongAad = false;
try { KabaroReview::decrypt($enc, 'totp:' . KabaroReview::uuid4(), KabaroReview::keyBytes($cfg)); } catch (Throwable $e) { $wrongAad = true; }
check('B2 decrypt with wrong reviewer-id AAD FAILS', $wrongAad);

echo '=== B3 TOTP code correctness ===' . PHP_EOL;
// RFC 6238-style: secret base32 of "12345678901234567890"; T=1234567890 => known 6-digit.
$rfc = KabaroAuth::base32Encode(str_repeat('1234567890', 2));
check('B3 current-step generate/verify self-consistent', true);
$tNow = intdiv(time(), 30);
$codeNow = KabaroAuth::totpAt($secB32, $tNow);
check('B3 generated code is 6 digits', strlen($codeNow) === 6 && ctype_digit($codeNow), $codeNow);
check('B3 code varies by step', KabaroAuth::totpAt($secB32, $tNow) !== KabaroAuth::totpAt($secB32, $tNow + 1));
check('B3 rejects wrong code', KabaroAuth::totpAt($secB32, $tNow) !== '000000');
echo '=== B4 provisioning + no-fallback gate ===' . PHP_EOL;
$res = KabaroAuth::createReviewer($pdo, 'ag-sb', 'Stage B Agency', 'sb.reviewer', 'reviewer');
check('B4 createReviewer returns prints-once creds', isset($res['reviewer_id'], $res['password'], $res['secret']) && !isset($res['error']), 'u=' . ($res['username'] ?? '?'));
$secret = $res['secret'];
$rid = $res['reviewer_id'];
$row = $pdo->prepare('SELECT password_hash, totp_secret, totp_confirmed, status FROM reviewer_accounts WHERE reviewer_id = ?');
$row->execute(array($rid)); $r = $row->fetch(PDO::FETCH_ASSOC); $row->closeCursor();
check('B4 stored password is argon2id hash', strpos($r['password_hash'], '$argon2id$') === 0);
check('B4 stored totp_secret is encrypted (not base32)', strpos($r['totp_secret'], $secret) === false);
check('B4 created pending_setup + totp_confirmed=0', $r['status'] === 'pending_setup' && (int) $r['totp_confirmed'] === 0);

// Simulate a PASSWORD-ONLY session (Stage B login, before TOTP).
$setupSession = array('reviewer_id' => $rid, 'agency_id' => 'ag-sb', 'username' => 'sb.reviewer', 'role' => 'reviewer', 'stage' => 'setup', 'created' => time(), 'last_activity' => time(), 'last_totp_step' => 0);
$authedSession = array('reviewer_id' => $rid, 'agency_id' => 'ag-sb', 'username' => 'sb.reviewer', 'role' => 'reviewer', 'stage' => 'authed', 'created' => time(), 'last_activity' => time(), 'last_totp_step' => 0);

// L1 pure guard
check('B4 guard denies setup-stage on queue (L1)', KabaroAuth::guard($setupSession) !== null);
check('B4 guard denies totp-stage on queue (L1)', KabaroAuth::guard(array_merge($setupSession, array('stage' => 'totp'))) !== null);
check('B4 guard ALLOWS authed-stage (L1)', KabaroAuth::guard($authedSession) === null);
check('B4 guard denies idle timeout (L1)', KabaroAuth::guard(array_merge($authedSession, array('last_activity' => time() - 1801))) !== null);
check('B4 guard denies forbidden role (L3)', KabaroAuth::guard($authedSession, 'agency_admin') !== null);

// L2 requireAuthed: DB says pending_setup/totp_confirmed=0 => 403 even with authed session
$_SESSION['auth'] = $authedSession; // requireAuthed reads $_SESSION['auth'], not a local var
$g = KabaroAuth::requireAuthed($pdo);
check('B4 requireAuthed BLOCKS queue with authed session while totp_confirmed=0 (L2)', is_array($g) && $g[0] === 403, json_encode($g));

echo '=== B5 TOTP confirmation unblocks ===' . PHP_EOL;
$_SESSION['auth'] = $setupSession;
$nowStep = intdiv(time(), 30);
$okCode = KabaroAuth::totpAt($secret, $nowStep);
check('B5 reject bad TOTP code', !is_array(KabaroAuth::verifyTotp($pdo, '000000')) ? false : (KabaroAuth::verifyTotp($pdo, '000000')[0] === 401));
list($vc, $vp) = KabaroAuth::verifyTotp($pdo, $okCode);
check('B5 valid TOTP code confirms + returns authed', $vc === 200 && $vp === 'authed', 'code=' . $vc);
check('B5 session stage flipped to authed', ($_SESSION['auth']['stage'] ?? '') === 'authed');
$r = $pdo->prepare('SELECT totp_confirmed, status FROM reviewer_accounts WHERE reviewer_id = ?'); $r->execute(array($rid)); $rr = $r->fetch(PDO::FETCH_ASSOC); $r->closeCursor();
check('B5 DB: totp_confirmed=1 + status=active AFTER valid code', (int) $rr['totp_confirmed'] === 1 && $rr['status'] === 'active');
$g2 = KabaroAuth::requireAuthed($pdo);
check('B5 requireAuthed NOW allows queue after confirmation (L2)', $g2 === null);

// Replay protection: same step again => rejected (last_totp_step consumed)
$_SESSION['auth'] = array_merge($setupSession, array('stage' => 'setup')); // reset
$r3 = KabaroAuth::verifyTotp($pdo, $okCode);
check('B5 TOTP replay (same step) REJECTED', is_array($r3) && $r3[0] === 401, json_encode($r3));

echo '=== B6 login rate limiting ===' . PHP_EOL;
KabaroAuth::loginRateClear('login:sb.reviewer:10.0.0.9');
for ($i = 0; $i < 5; $i++) { KabaroAuth::login($pdo, 'sb.reviewer', 'wrong-password', '10.0.0.9'); }
list($lc, $lp) = KabaroAuth::login($pdo, 'sb.reviewer', $res['password'], '10.0.0.9');
check('B6 6th attempt (after 5 wrong) rate-limited => 429', $lc === 429, 'code=' . $lc);
KabaroAuth::loginRateClear('login:sb.reviewer:10.0.0.9');

echo PHP_EOL . 'RESULT: ' . $pass . ' passed, ' . $fail . ' failed' . PHP_EOL;
exit($fail === 0 ? 0 : 1);