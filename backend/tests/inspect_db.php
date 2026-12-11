<?php
// Inspect the dev SQLite badge registry (ground truth for Stage 1 tests).
$pdo = new PDO('sqlite:backend/.data/verify-dev.sqlite');
echo '== verified_badges ==' . PHP_EOL;
foreach ($pdo->query('SELECT badge_id, expires_at, status, recovery_code_hash, meta FROM verified_badges ORDER BY rowid') as $r) {
  echo $r['badge_id'] . ' | exp=' . $r['expires_at'] . ' | ' . $r['status']
     . ' | hash=' . (is_string($r['recovery_code_hash']) ? substr($r['recovery_code_hash'], 0, 8) : 'NULL')
     . ' | meta=' . $r['meta'] . PHP_EOL;
}
echo '== counts ==' . PHP_EOL;
echo 'active badges: ' . $pdo->query('SELECT COUNT(*) FROM verified_badges WHERE status = \'active\'')->fetchColumn(0) . PHP_EOL;
echo 'revoked badges: ' . $pdo->query('SELECT COUNT(*) FROM verified_badges WHERE status = \'revoked\'')->fetchColumn(0) . PHP_EOL;
echo 'requests: ' . $pdo->query('SELECT COUNT(*) FROM verification_requests')->fetchColumn(0) . PHP_EOL;
echo 'badges with non-null recovery hash: ' . $pdo->query('SELECT COUNT(*) FROM verified_badges WHERE recovery_code_hash IS NOT NULL')->fetchColumn(0) . PHP_EOL;