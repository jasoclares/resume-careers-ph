<?php
/**
 * Kabaro — purge-expired-documents cron entry point.
 *
 * Intended to be invoked by a scheduled task (every 3 hours in production):
 *   php /home/<user>/backend/bin/purge-documents.php
 *
 * Reads KABARO_DOC_DIR + KABARO_DOC_KEY + DB config from env (same as config.php).
 * Logs purge counts to the Kabaro logger. Run output is safe to discard:
 *   0 3,6,9,12,15,18,21 * * * /usr/local/bin/php /home/<user>/backend/bin/purge-documents.php >/dev/null 2>&1
 */
// Web-execution guard: CLI/cron only (defense in depth on a shared docroot).
if (PHP_SAPI !== 'cli') { http_response_code(404); exit("Not found\n"); }

$GLOBALS['KABARO_CONFIG'] = require __DIR__ . '/../lib/config.php';
require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/logger.php';
require __DIR__ . '/../lib/review.php';

$cfg = $GLOBALS['KABARO_CONFIG'];
$pdo   = KabaroReview::pdo();
if (!$pdo) {
  error_log('KabaroPurge: no database connection — skipping.');
  exit(0);
}
$dir   = KabaroReview::docDir($cfg);
if ($dir === null) {
  error_log('KabaroPurge: KABARO_DOC_DIR not set — skipping.');
  exit(0);
}

$count = KabaroReview::purgeExpiredDocuments($pdo, $dir);
if ($count > 0) {
  // KabaroLogger::log inside purgeExpiredDocuments already logged the count.
  echo 'purge ok: removed ' . $count . ' document(s)' . PHP_EOL;
} else {
  echo 'purge ok: 0 documents pending removal' . PHP_EOL;
}
exit(0);
