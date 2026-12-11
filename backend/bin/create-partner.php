<?php
// CLI helper to create a test partner.
// Usage: php backend/bin/create-partner.php "Partner Name" [quota_per_quarter]
// Web-execution guard: CLI only (defense in depth on a shared docroot).
if (PHP_SAPI !== 'cli') { http_response_code(404); exit("Not found\n"); }

putenv('KABARO_DEV_DB=sqlite');
$cfg = require __DIR__ . '/../lib/config.php';
require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/partner.php';

$name = $argv[1] ?? 'Test Partner';
$quota = isset($argv[2]) ? (int) $argv[2] : 5;  // default 5 for testing

$pdo = KabaroDb::connect($cfg);
if (!$pdo) { fwrite(STDERR, "DB unavailable\n"); exit(1); }

$result = KabaroPartner::createPartner($pdo, $name, $quota);
echo "partner_id: " . $result['partner_id'] . "\n";
echo "api_key:    " . $result['api_key'] . "\n";
echo "quota/q:    " . $result['quota_per_quarter'] . "\n";
echo "SAVE THIS KEY — it won't be shown again.\n";
