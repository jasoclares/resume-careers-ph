<?php
/**
 * Stage C acceptance — decision->badge, seafarer appeals+status polling,
 * boundary-correct rate limiting, purge schedule.
 */
putenv('KABARO_DEV_DB=sqlite');
putenv('KABARO_DOC_KEY=' . base64_encode(str_repeat("\x33", 32)));
$cfg = $GLOBALS['KABARO_CONFIG'] = require __DIR__ . '/../lib/config.php';
$cfg['verify_mode'] = 'manual';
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

// Both schemas must exist: KabaroVerify::pdo() creates verified_badges +
// verification_requests base tables; KabaroReview::pdo() adds the manual-review
// tables AND runs migrateRequests() (agency_id, claim_code_hash, decided_*,
// appeal_of_request_id, recovery_code_enc). Same shared SQLite file, so order
// does not matter — but both must be initialized for recordDecision (which
// writes verified_badges) to pass here.
$pdo = KabaroVerify::pdo();
if (!$pdo) { echo 'FATAL: no DB connection' . PHP_EOL; exit(1); }
$pdo = KabaroReview::pdo();
if (!$pdo) { echo 'FATAL: no review DB connection' . PHP_EOL; exit(1); }

echo '=== C1 getStatusByClaim (before decision: pending) ===' . PHP_EOL;
$claimRaw = KabaroVerify::recoveryGenerate();
$claimHash = KabaroVerify::recoveryHash($claimRaw);
$requestId = KabaroReview::uuid4();
$pdo->prepare('INSERT INTO verification_requests (request_id, status, expires_at, audit_only, agency_id, claim_code_hash) VALUES (?, ?, ?, ?, ?, ?)')
    ->execute(array($requestId, 'pending', gmdate('Y-m-d H:i:s', time() + 86400), json_encode(array()), 'ag-test', $claimHash));

$status = KabaroVerify::getStatusByClaim($claimRaw, $pdo);
check('C1 pending returns status=pending', $status['status'] === 'pending', json_encode($status));
echo '=== C2 getStatusByClaim (invalid claim rejected) ===' . PHP_EOL;
$bad = KabaroVerify::getStatusByClaim('INVALID-CLAIM-CODE', $pdo);
check('C2 invalid claim returns error', isset($bad['error']), json_encode($bad));

echo '=== C3 recordDecision (approve -> badge + recovery_code_enc) ===' . PHP_EOL;
$decision = KabaroVerify::recordDecision($requestId, 'approved', 'rev-test-001', $pdo, $cfg);
check('C3 approve returns status=confirmed', $decision['status'] === 'confirmed', json_encode($decision));
check('C3 returns badge_id (UUID)', isset($decision['badge_id']) && strlen($decision['badge_id']) === 36, json_encode($decision));
check('C3 reviewer NOT returned recovery_code (PII leak guard)', !isset($decision['recovery_code']), json_encode($decision));

$row = $pdo->prepare('SELECT recovery_code_enc FROM verification_requests WHERE request_id = ?');
$row->execute(array($requestId));
$r = $row->fetch(PDO::FETCH_ASSOC);
check('C3 recovery_code_enc is set (encrypted at rest)', !empty($r['recovery_code_enc']), json_encode($r));
check('C3 recovery_code_enc is NOT plaintext', strpos($r['recovery_code_enc'], $claimRaw) === false, 'ciphertext != plaintext');

echo '=== C4 getStatusByClaim (after approve -> seafarer gets recovery_code) ===' . PHP_EOL;
$postStatus = KabaroVerify::getStatusByClaim($claimRaw, $pdo);
check('C4 status=confirmed', $postStatus['status'] === 'confirmed', json_encode($postStatus));
check('C4 seafarer CAN read recovery_code', isset($postStatus['recovery_code']) && KabaroVerify::recoveryValid($postStatus['recovery_code']), json_encode(array_keys($postStatus)));

echo '=== C5 recordDecision (reject) ===' . PHP_EOL;
$requestId2 = KabaroReview::uuid4();
$claim2 = KabaroVerify::recoveryGenerate();
$claimHash2 = KabaroVerify::recoveryHash($claim2);
$pdo->prepare('INSERT INTO verification_requests (request_id, status, expires_at, audit_only, agency_id, claim_code_hash) VALUES (?, ?, ?, ?, ?, ?)')
    ->execute(array($requestId2, 'pending', gmdate('Y-m-d H:i:s', time() + 86400), json_encode(array()), 'ag-test', $claimHash2));

$rejectResult = KabaroVerify::recordDecision($requestId2, 'rejected', 'rev-test-001', $pdo, $cfg);
check('C5 reject returns status=rejected', $rejectResult['status'] === 'rejected', json_encode($rejectResult));
check('C5 reject does NOT return badge_id', !isset($rejectResult['badge_id']), json_encode($rejectResult));

echo '=== C6 createAppeal (rejected->appeal, approved->422) ===' . PHP_EOL;
$appealResult = KabaroVerify::createAppeal($requestId2, $claim2, 'Second-opinion request', $pdo);
check('C6 appeal created for rejected request', $appealResult['ok'] === true, json_encode($appealResult));
check('C6 appeal links to original', isset($appealResult['request_id']), json_encode($appealResult));

$appealOnApproved = KabaroVerify::createAppeal($requestId, $claimRaw, 'cannot appeal approved', $pdo);
check('C6 cannot appeal approved -> error', $appealOnApproved['error'] === 'not_appealable', json_encode($appealOnApproved));

echo '=== C7 getStatusByClaim (appeal shows status=pending) ===' . PHP_EOL;
// After an appeal, the seafarer polls with the NEW claim code returned by the
// appeal (createAppeal issues a fresh claim code) — not the original one.
$appealStatus = KabaroVerify::getStatusByClaim($appealResult['claim_code'], $pdo);
check('C7 appeal shows status=pending', $appealStatus['status'] === 'pending', json_encode($appealStatus));
check('C7 appeal has appeal_of_request_id', isset($appealStatus['appeal_of_request_id']), json_encode($appealStatus));

echo '=== C8 status polling rate limiter (boundary-correct) ===' . PHP_EOL;
$claim3 = KabaroVerify::recoveryGenerate();
$claimHash3 = KabaroVerify::recoveryHash($claim3);
$requestId3 = KabaroReview::uuid4();
$pdo->prepare('INSERT INTO verification_requests (request_id, status, expires_at, audit_only, agency_id, claim_code_hash) VALUES (?, ?, ?, ?, ?, ?)')
    ->execute(array($requestId3, 'pending', gmdate('Y-m-d H:i:s', time() + 86400), json_encode(array()), 'ag-test', $claimHash3));
$ip = '10.0.0.50';
$rlKey = 'status:' . $claim3 . ':' . $ip;
KabaroVerify::statusRateClear($rlKey);
// STATUS_RL_MAX = 10 → requests 1..10 are allowed; the 11th (the one that
// pushes the count past the cap) is the CROSSING request and must be denied
// ITSELF — not just the 12th. That is the exact boundary class we fixed in the
// Stage B login limiter; this test proves it carries over to status polling.
for ($i = 0; $i < 10; $i++) { KabaroVerify::getStatusByClaim($claim3, $pdo, $ip); }
$result11th = KabaroVerify::getStatusByClaim($claim3, $pdo, $ip);
check('C8 crossing request (11th) denied itself (boundary)', isset($result11th['error']) && $result11th['error'] === 'rate_limited', json_encode($result11th));

echo '=== C9 purge schedule registered ===' . PHP_EOL;
check('C9 bin/purge-documents.php exists', file_exists(__DIR__ . '/../bin/purge-documents.php'));
check('C9 cron-setup.md documents schedule', file_exists(__DIR__ . '/../cron-setup.md'));

echo PHP_EOL . 'RESULT: ' . $pass . ' passed, ' . $fail . ' failed' . PHP_EOL;
exit($fail === 0 ? 0 : 1);