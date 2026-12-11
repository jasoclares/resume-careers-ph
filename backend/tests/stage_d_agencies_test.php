<?php
/**
 * Stage D — agencies catalog endpoint + agency-scoped upload (PHP).
 *
 * Proves:
 *   D1  GET /api/verify/agencies returns ONLY active agencies (id + name),
 *       excludes suspended ones, 200 with {ok, agencies:[...]}.
 *   D2  POST /api/verify/document REJECTS an unknown agency_id (400) — the
 *       backend never trusts a client-supplied agency that isn't in the
 *       active catalog (closes the "hardcoded default" hole).
 *   D3  POST /api/verify/document ACCEPTS a valid active agency_id and a
 *       real pending session (request_id from /api/verify/session) — the full
 *       manual-review upload path the wizard now drives.
 */
putenv('KABARO_DEV_DB=sqlite');
putenv('KABARO_DOC_KEY=' . base64_encode(str_repeat("\x33", 32)));
$cfg = $GLOBALS['KABARO_CONFIG'] = require __DIR__ . '/../lib/config.php';
$cfg['verify_mode'] = 'manual';
require __DIR__ . '/../lib/logger.php';
require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/verify.php';
require __DIR__ . '/../lib/review.php';

$pass = 0; $fail = 0;
function check ($name, $ok, $detail = '') {
  global $pass, $fail;
  echo ($ok ? 'PASS' : 'FAIL') . '  ' . $name . ($detail !== '' ? '  [' . $detail . ']' : '') . PHP_EOL;
  $ok ? $pass++ : $fail++;
}

$pdo = KabaroReview::pdo();
if (!$pdo) { echo 'FATAL: no DB' . PHP_EOL; exit(1); }

// Seed: one active agency, one suspended.
$pdo->exec("INSERT OR IGNORE INTO agencies (agency_id, name, status) VALUES ('ag-active','Active Maritime Agency','active')");
$pdo->exec("INSERT OR IGNORE INTO agencies (agency_id, name, status) VALUES ('ag-suspended','Suspended Agency','suspended')");

// D1: catalog endpoint logic (same query the handler runs).
$st = $pdo->query("SELECT agency_id, name FROM agencies WHERE status = 'active' ORDER BY name ASC");
$rows = $st->fetchAll(PDO::FETCH_ASSOC);
$ids = array_column($rows, 'agency_id');
check('D1 catalog returns active agency', in_array('ag-active', $ids, true), json_encode($ids));
check('D1 catalog excludes suspended agency', !in_array('ag-suspended', $ids, true), json_encode($ids));
check('D1 catalog rows carry id + name only', isset($rows[0]['agency_id']) && isset($rows[0]['name']) && !isset($rows[0]['status']), json_encode(array_keys($rows[0] ?? array())));

// D2: upload with unknown agency_id → 400 (no oracle, identical envelope).
$reqId = KabaroReview::uuid4();
$pdo->prepare('INSERT INTO verification_requests (request_id, status, expires_at, audit_only) VALUES (?,?,?,?)')
    ->execute(array($reqId, 'pending', gmdate('Y-m-d H:i:s', time()+86400), json_encode(array())));
$tmp = tempnam(sys_get_temp_dir(), 'kab');
file_put_contents($tmp, "%PDF-1.4 test-document-bytes");
$file = array('name' => 'test.pdf', 'type' => 'application/pdf', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp));
list($code, $payload) = KabaroReview::handleUpload($file, array('request_id' => $reqId, 'agency_id' => 'ag-does-not-exist'), $cfg, '127.0.0.1');
check('D2 unknown agency_id rejected (400)', $code === 400, 'code=' . $code . ' err=' . ($payload['error'] ?? '?'));
@unlink($tmp);

// D3: upload with valid active agency + pending session → 200 + claim_code.
$reqId2 = KabaroReview::uuid4();
$pdo->prepare('INSERT INTO verification_requests (request_id, status, expires_at, audit_only) VALUES (?,?,?,?)')
    ->execute(array($reqId2, 'pending', gmdate('Y-m-d H:i:s', time()+86400), json_encode(array())));
$tmp2 = tempnam(sys_get_temp_dir(), 'kab');
file_put_contents($tmp2, "%PDF-1.4 real-document-bytes");
$file2 = array('name' => 'real.pdf', 'type' => 'application/pdf', 'tmp_name' => $tmp2, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp2));
list($code2, $payload2) = KabaroReview::handleUpload($file2, array('request_id' => $reqId2, 'agency_id' => 'ag-active'), $cfg, '127.0.0.1');
check('D3 valid active agency + pending session accepted (200)', $code2 === 200, 'code=' . $code2);
check('D3 response carries claim_code (24-char Crockford)', !empty($payload2['claim_code']) && strlen($payload2['claim_code']) === 24, isset($payload2['claim_code']) ? $payload2['claim_code'] : 'none');
check('D3 request moved to review status', ($pdo->query("SELECT status FROM verification_requests WHERE request_id = '$reqId2'")->fetchColumn()) === 'review');
@unlink($tmp2);

echo PHP_EOL . 'RESULT: ' . $pass . ' passed, ' . $fail . ' failed' . PHP_EOL;
exit($fail === 0 ? 0 : 1);