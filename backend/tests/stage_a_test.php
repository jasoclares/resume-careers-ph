<?php
/**
 * Stage A acceptance — manual review (partner-agency verification).
 * Proves, against the dev SQLite store:
 *   P1  locked policy constants (72h doc retention, 12-month audit, 40/h view flag)
 *   P2  schema: 4 new tables + verification_requests migration columns
 *   P3  crypto: fail-closed without key, AES-256-GCM roundtrip, tamper detection,
 *       on-disk bytes are ciphertext (never plaintext)
 *   P4  upload: claim code issued (Crockford 24), row + file created, scan_status
 *       honestly 'skipped' when no ClamAV is configured
 *   P5  rejections: bad MIME 415, oversize 413, missing key 503
 *   P6  AGENCY ISOLATION (structural): analytics_events has NO agency_id column —
 *       INSERT with agency_id must FAIL; queueForAgency() never returns another
 *       agency's requests (same style as the vessel_type CHECK test)
 *   P7  misconduct guard: 41 views in the window -> reviewerViewCount=41 >
 *       VIEW_RATE_LIMIT(40) -> flagged
 *   P8  retention purge: decided >72h and abandoned-expired docs are purged;
 *       recently-decided docs are NOT
 */
putenv('KABARO_DEV_DB=sqlite');
putenv('KABARO_DOC_KEY=' . base64_encode(str_repeat("\x5A", 32)));

$cfg = $GLOBALS['KABARO_CONFIG'] = require __DIR__ . '/../lib/config.php';
$cfg['doc_dir'] = __DIR__ . '/../.data/docs-stage-a-test'; // isolated test artifact dir
$GLOBALS['KABARO_CONFIG']['doc_dir'] = $cfg['doc_dir'];

require __DIR__ . '/../lib/logger.php';
require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/verify.php';
require __DIR__ . '/../lib/review.php';
require __DIR__ . '/../lib/analytics.php';

// Fresh, isolated artifact dir per run (stale .bin files from prior runs would
// make the purge assertions ambiguous).
foreach (glob($cfg['doc_dir'] . '/*.bin') ?: array() as $f) { @unlink($f); }

// The shared dev SQLite file may carry a STALE verification_documents table
// from an earlier DDL revision (deleted_at defaulted to a date instead of
// NULL). Drop it so ensureSchema recreates it with the current DDL. Prod
// MySQL is unaffected: fresh imports always use schema.sql's NULL default.
$raw = new PDO('sqlite:' . __DIR__ . '/../.data/kabaro-dev.sqlite');
$raw->exec('DROP TABLE IF EXISTS verification_documents');
$raw = null;

// Create the analytics/partner tables EARLY, while only one connection exists.
// (KabaroDb::ensureSchema needs a write lock; sharing one SQLite file across
// two PDO connections makes ordering matter in long-lived processes.)
KabaroDb::connect($GLOBALS['KABARO_CONFIG']);

$pass = 0; $fail = 0;
function check ($name, $ok, $detail = '') {
  global $pass, $fail;
  echo ($ok ? 'PASS' : 'FAIL') . '  ' . $name . ($detail !== '' ? '  [' . $detail . ']' : '') . PHP_EOL;
  $ok ? $pass++ : $fail++;
}

echo '=== P1 locked policy constants ===' . PHP_EOL;
$pol = KabaroReview::policySummary();
check('P1 doc_retention_hours=72',    $pol['doc_retention_hours'] === 72);
check('P1 audit_log_months=12',       $pol['audit_log_months'] === 12);
check('P1 view_rate_limit=40',        $pol['view_rate_limit'] === 40);
check('P1 review_turnaround=3-5 business days', $pol['review_turnaround'] === '3-5 business days');

echo '=== P2 schema ===' . PHP_EOL;
$pdo = KabaroReview::pdo();
check('P2 pdo connected', $pdo instanceof PDO);
$tbls = array();
foreach ($pdo->query("SELECT name FROM sqlite_master WHERE type='table'") as $r) { $tbls[] = $r['name']; }
foreach (array('agencies','reviewer_accounts','verification_documents','document_access_log') as $t) {
  check("P2 table $t exists", in_array($t, $tbls, true));
}
$cols = array();
foreach ($pdo->query('PRAGMA table_info(verification_requests)') as $r) { $cols[] = $r['name']; }
foreach (array('agency_id','claim_code_hash','decided_at','decided_by','decision','appeal_of_request_id') as $c) {
  check("P2 verification_requests.$c migrated", in_array($c, $cols, true));
}

echo '=== P3 crypto ===' . PHP_EOL;
$noKey = $cfg; $noKey['doc_key'] = '';
check('P3 keyBytes unset -> null (fail closed)', KabaroReview::keyBytes($noKey) === null);
$key = KabaroReview::keyBytes($cfg);
check('P3 keyBytes decodes to 32 bytes', is_string($key) && strlen($key) === 32);
$pt = str_repeat('SEAMAN BOOK SECRET BYTES ', 400) . "\xF0\x9F\x8C\x8A";
$ct = KabaroReview::encrypt($pt, 'doc-1', $key);
check('P3 ciphertext differs from plaintext', $ct !== $pt && strpos($ct, 'SEAMAN') === false);
check('P3 wire format len = 12 IV + 16 tag + ct', strlen($ct) === 12 + 16 + strlen($pt));
check('P3 decrypt roundtrip', KabaroReview::decrypt($ct, 'doc-1', $key) === $pt);
$tampered = $ct; $tampered[40] = $tampered[40] === 'A' ? 'B' : 'A';
$tamperBlocked = false;
try { KabaroReview::decrypt($tampered, 'doc-1', $key); } catch (Throwable $e) { $tamperBlocked = true; }
check('P3 tampered blob rejected (GCM auth)', $tamperBlocked);
$wrongAad = false;
try { KabaroReview::decrypt($ct, 'doc-OTHER', $key); } catch (Throwable $e) { $wrongAad = true; }
check('P3 blob bound to doc_id (AAD swap rejected)', $wrongAad);
echo '=== P4/P5 upload endpoint (direct lib call) ===' . PHP_EOL;
$pdo->exec("INSERT OR IGNORE INTO agencies (agency_id, name, status) VALUES ('ag-A','Test Agency A','active'), ('ag-B','Test Agency B','active')");
$mkReq = function ($rid, $agency = null) use ($pdo) {
  $pdo->prepare("INSERT INTO verification_requests (request_id, status, expires_at, audit_only, agency_id) VALUES (?, 'pending', ?, '{}', ?)")
      ->execute(array($rid, gmdate('Y-m-d H:i:s', time() + 86400), $agency));
};
$ridOk = 'req-' . bin2hex(random_bytes(8));
$mkReq($ridOk, null);
$tmp = tempnam(sys_get_temp_dir(), 'doc');
file_put_contents($tmp, "%PDF-1.4\n" . str_repeat('seaman-book-bytes ', 500));
$fileArr = array('tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => UPLOAD_ERR_OK, 'name' => 'seaman-book.pdf');
list($code, $payload) = KabaroReview::handleUpload($fileArr, array('request_id' => $ridOk, 'agency_id' => 'ag-A'), $GLOBALS['KABARO_CONFIG'], '127.0.0.1');
check('P4 valid PDF upload -> 200', $code === 200, 'code=' . $code);
check('P4 claim_code Crockford 24 chars', isset($payload['claim_code']) && preg_match('/^[0-9A-HJ-NP-TV-Z]{24}$/', $payload['claim_code']) === 1);
$st = $pdo->prepare('SELECT claim_code_hash, status, agency_id FROM verification_requests WHERE request_id = ?');
$st->execute(array($ridOk)); $row = $st->fetch(PDO::FETCH_ASSOC); $st->closeCursor();
check('P4 request -> review + agency set', $row['status'] === 'review' && $row['agency_id'] === 'ag-A');
check('P4 claim_code_hash = SHA-256 of code (never plaintext)', $row['claim_code_hash'] === KabaroVerify::recoveryHash($payload['claim_code']));
check('P4 scan_status honestly skipped (no ClamAV configured)', $payload['scan_status'] === 'skipped');
$docId = $payload['doc_id'];
$st = $pdo->prepare('SELECT deleted_at FROM verification_documents WHERE doc_id = ?');
$st->execute(array($docId)); $na = $st->fetch(PDO::FETCH_ASSOC); $st->closeCursor();
check('P4 index row starts with deleted_at NULL (fresh DDL)', $na !== false && $na['deleted_at'] === null, 'deleted_at=' . var_export($na['deleted_at'] ?? '(no row)', true));
$docFile = $cfg['doc_dir'] . '/' . $docId . '.bin';
$onDisk = file_exists($docFile) ? file_get_contents($docFile) : '';
check('P4 file stored + is ciphertext', $onDisk !== '' && strpos($onDisk, 'seaman-book-bytes') === false);
check('P4 file decrypts to original (AES-256-GCM + doc_id AAD)', KabaroReview::decrypt($onDisk, $docId, $key) === file_get_contents($tmp));
$st = $pdo->prepare('SELECT mime, size_bytes, scan_status FROM verification_documents WHERE doc_id = ?');
$st->execute(array($docId)); $drow = $st->fetch(PDO::FETCH_ASSOC); $st->closeCursor();
check('P4 index row: pdf mime + size + skipped', $drow && $drow['mime'] === 'application/pdf' && (int)$drow['size_bytes'] === (int)$fileArr['size'] && $drow['scan_status'] === 'skipped');

// P5 rejections
$ridTxt = 'req-' . bin2hex(random_bytes(8)); $mkReq($ridTxt, 'ag-A');
file_put_contents($tmp, 'plain text, not a document');
$faTxt = array('tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => UPLOAD_ERR_OK, 'name' => 'x.txt');
list($code, $payload) = KabaroReview::handleUpload($faTxt, array('request_id' => $ridTxt, 'agency_id' => 'ag-A'), $GLOBALS['KABARO_CONFIG'], '127.0.0.1');
check('P5 bad MIME -> 415', $code === 415);
$ridBig = 'req-' . bin2hex(random_bytes(8)); $mkReq($ridBig, 'ag-A');
file_put_contents($tmp, str_repeat('B', 11 * 1024 * 1024));
$faBig = array('tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => UPLOAD_ERR_OK, 'name' => 'big.pdf');
list($code, $payload) = KabaroReview::handleUpload($faBig, array('request_id' => $ridBig, 'agency_id' => 'ag-A'), $GLOBALS['KABARO_CONFIG'], '127.0.0.1');
check('P5 oversize (11MB) -> 413', $code === 413);
$noKeyCfg = $GLOBALS['KABARO_CONFIG']; $noKeyCfg['doc_key'] = '';
$ridNK = 'req-' . bin2hex(random_bytes(8)); $mkReq($ridNK, 'ag-A');
file_put_contents($tmp, "%PDF-1.4\nx");
$faNK = array('tmp_name' => $tmp, 'size' => filesize($tmp), 'error' => UPLOAD_ERR_OK, 'name' => 'a.pdf');
list($code, $payload) = KabaroReview::handleUpload($faNK, array('request_id' => $ridNK, 'agency_id' => 'ag-A'), $noKeyCfg, '127.0.0.1');
check('P5 missing key -> 503 (fail closed)', $code === 503);
@unlink($tmp);

echo '=== P6 AGENCY ISOLATION (structural, vessel-CHECK style) ===' . PHP_EOL;
KabaroDb::connect($GLOBALS['KABARO_CONFIG']); // ensures analytics_events exists
$db = KabaroReview::pdo();
$cols2 = array();
foreach ($db->query('PRAGMA table_info(analytics_events)') as $r) { $cols2[] = $r['name']; }
check('P6 analytics_events has NO agency_id column', !in_array('agency_id', $cols2, true));
$structurallyRejected = false; $errMsg = '';
try { $db->exec("INSERT INTO analytics_events (event_type, agency_id) VALUES ('verification_completed','ag-A')"); }
catch (Throwable $e) { $structurallyRejected = true; $errMsg = $e->getMessage(); }
check('P6 INSERT analytics_events WITH agency_id REJECTED', $structurallyRejected, substr($errMsg, 0, 60));

foreach (array('ag-A', 'ag-B') as $ag) { for ($i = 0; $i < 2; $i++) { $mkReq('q-' . $ag . '-' . $i . '-' . bin2hex(random_bytes(4)), $ag); } }
$queueA = KabaroReview::queueForAgency($db, 'ag-A');
$leaked = 0;
foreach ($queueA as $r) { if (strpos($r['request_id'], 'ag-B') !== false) $leaked++; }
check('P6 queueForAgency(ag-A) returns ONLY ag-A rows', count($queueA) >= 2 && $leaked === 0, 'rows=' . count($queueA) . ' leaked=' . $leaked);

echo '=== P7 reviewer view-rate guard ===' . PHP_EOL;
$rv = 'rvw-' . bin2hex(random_bytes(6));
$rrid = 'req-' . bin2hex(random_bytes(8)); $mkReq($rrid, 'ag-A');
for ($i = 0; $i < 41; $i++) { KabaroReview::logAccess($db, $rv, $rrid, 'view', '10.0.0.9', 'test-ua'); }
check('P7 41 views counted in window', KabaroReview::reviewerViewCount($db, $rv) === 41);
check('P7 rate EXCEEDED at >40/hour (Stage B flag path)', KabaroReview::viewRateExceeded($db, $rv) === true);

echo '=== P8 retention purge (locked 72h / 30d) ===' . PHP_EOL;
$mkDoc = function ($rid) use ($db, $cfg) {
  $doc = 'doc-' . bin2hex(random_bytes(8));
  file_put_contents($cfg['doc_dir'] . '/' . $doc . '.bin', KabaroReview::encrypt('bytes-' . $doc, $doc, KabaroReview::keyBytes($cfg)));
  $db->prepare('INSERT INTO verification_documents (doc_id, request_id, mime, size_bytes, sha256, scan_status) VALUES (?, ?, ?, ?, ?, ?)')
     ->execute(array($doc, $rid, 'application/pdf', 9, hash('sha256', 'bytes-' . $doc), 'skipped'));
  return $doc;
};
$oldDecided = 'req-' . bin2hex(random_bytes(8)); $mkReq($oldDecided, 'ag-A');
$db->exec("UPDATE verification_requests SET status='confirmed', decision='approved', decided_at='" . gmdate('Y-m-d H:i:s', time() - 73 * 3600) . "' WHERE request_id='$oldDecided'");
$docOld = $mkDoc($oldDecided);
$recent = 'req-' . bin2hex(random_bytes(8)); $mkReq($recent, 'ag-A');
$db->exec("UPDATE verification_requests SET status='confirmed', decision='approved', decided_at='" . gmdate('Y-m-d H:i:s', time() - 3600) . "' WHERE request_id='$recent'");
$docNew = $mkDoc($recent);
$abandoned = 'req-' . bin2hex(random_bytes(8));
$db->prepare("INSERT INTO verification_requests (request_id, status, expires_at, audit_only, agency_id) VALUES (?, 'review', ?, '{}', 'ag-A')")
   ->execute(array($abandoned, gmdate('Y-m-d H:i:s', time() - 31 * 86400)));
$docAb = $mkDoc($abandoned);
$purgedN = KabaroReview::purgeExpiredDocuments($db, $cfg['doc_dir'], time());
check('P8 >72h-decided doc purged, file removed', !file_exists($cfg['doc_dir'] . '/' . $docOld . '.bin'));
check('P8 recently-decided (1h) doc NOT purged', file_exists($cfg['doc_dir'] . '/' . $docNew . '.bin'));
check('P8 abandoned (>30d) doc purged', !file_exists($cfg['doc_dir'] . '/' . $docAb . '.bin'));
$stillIdx = 0;
$st = $db->prepare('SELECT COUNT(*) c FROM verification_documents WHERE doc_id = ? AND deleted_at IS NOT NULL');
$st->execute(array($docOld)); $stillIdx = (int)$st->fetch(PDO::FETCH_ASSOC)['c'];
check('P8 purged doc marked deleted_at in index', $stillIdx === 1);

echo PHP_EOL . 'RESULT: ' . $pass . ' passed, ' . $fail . ' failed' . PHP_EOL;
exit($fail === 0 ? 0 : 1);

