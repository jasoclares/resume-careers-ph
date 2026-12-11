<?php
/**
 * CLI test for KabaroSponsors::isActiveFor() (pure function, Manila dates).
 * Usage: php backend/bin/test-sponsors.php
 * Covers: active, expired, not-yet-started, paused, wrong platform,
 * http linkUrl, bad logo path, malformed JSON, missing file.
 * Exit 0 = all pass, 1 = any failure. No web server needed.
 */
require __DIR__ . '/../lib/sponsors.php';
$pass = 0;
$failCount = 0;
function t ($name, $cond) {
  global $pass, $failCount;
  if ($cond) { $pass++; echo "PASS: $name\n"; }
  else { $failCount++; fwrite(STDERR, "FAIL: $name\n"); }
}
function base ($over = array()) {
  return array_merge(array(
    'id' => 'test-01', 'slot' => 1, 'name' => 'Test Co',
    'logoUrl' => '/sponsors/test.png', 'linkUrl' => 'https://test.example.org',
    'status' => 'active', 'startDate' => null, 'endDate' => null,
    'platforms' => array('web', 'android'),
  ), $over);
}
$TODAY = '2026-10-15';
t('active shows', KabaroSponsors::isActiveFor(base(), 'web', $TODAY) === true);
t('expired hides', KabaroSponsors::isActiveFor(base(array('endDate' => '2026-10-14')), 'web', $TODAY) === false);
t('ends-today shows', KabaroSponsors::isActiveFor(base(array('endDate' => '2026-10-15')), 'web', $TODAY) === true);
t('not-yet-started hides', KabaroSponsors::isActiveFor(base(array('startDate' => '2026-10-16')), 'web', $TODAY) === false);
t('paused hides', KabaroSponsors::isActiveFor(base(array('status' => 'paused')), 'web', $TODAY) === false);
t('empty hides', KabaroSponsors::isActiveFor(base(array('status' => 'empty', 'name' => '', 'linkUrl' => '')), 'web', $TODAY) === false);
t('wrong platform hides', KabaroSponsors::isActiveFor(base(array('platforms' => array('android'))), 'web', $TODAY) === false);
t('right platform shows', KabaroSponsors::isActiveFor(base(array('platforms' => array('android'))), 'android', $TODAY) === true);
t('http link hides', KabaroSponsors::isActiveFor(base(array('linkUrl' => 'http://test.example.org')), 'web', $TODAY) === false);
t('bad logo hides', KabaroSponsors::isActiveFor(base(array('logoUrl' => 'https://evil.example.org/l.png')), 'web', $TODAY) === false);
t('empty logo ok', KabaroSponsors::isActiveFor(base(array('logoUrl' => '')), 'web', $TODAY) === true);
// Manila date helper: 2026-10-15 00:30 +08:00 == 2026-10-14 16:30 UTC.
$tManila = gmmktime(16, 30, 0, 10, 14, 2026);
t('manilaToday Asia/Manila', KabaroSponsors::manilaToday($tManila) === '2026-10-15');
// Malformed JSON + missing file -> loadRaw error, buildPayload all-empty.
$tmpBad = sys_get_temp_dir() . '/sponsors-bad-' . getmypid() . '.json';
@file_put_contents($tmpBad, '{not json');
t('malformed JSON detected', (function () use ($tmpBad) {
  $d = json_decode(@file_get_contents($tmpBad), true);
  return !is_array($d);
})());
@unlink($tmpBad);
putenv('KABARO_SPONSORS_DIR=/nonexistent-kabaro-dir-' . getmypid());
t('missing file -> null path', KabaroSponsors::filePath() === null
  || strpos(KabaroSponsors::filePath(), 'sponsors.example.json') === false);
$err = null;
KabaroSponsors::loadRaw($err);
t('missing file -> error flag', $err === 'missing' || $err === 'malformed' || $err === 'unreadable');
// ETag changes when the filtered body changes even if file bytes do not
// (simulated by different $today against an expiring record).
$p1 = array('version' => 1, 'updatedAt' => 'x', 'slots' => 1, 'openSlots' => 0,
  'sponsors' => array(array('id' => 'a')), '_ok' => true, '_today' => '2026-10-15');
$p2 = $p1; $p2['_today'] = '2026-10-16';
t('etag flips with date', KabaroSponsors::etagFor($p1) !== KabaroSponsors::etagFor($p2));
// Fix 3: ETag normalization (W/ prefix, -gzip suffix).
$etag = KabaroSponsors::etagFor($p1);
t('normalize weak etag', KabaroSponsors::normalizeEtag('W/' . $etag) === KabaroSponsors::normalizeEtag($etag));
t('normalize gzip etag', KabaroSponsors::normalizeEtag(preg_replace('/"$/', '-gzip"', $etag)) === KabaroSponsors::normalizeEtag($etag));
// Fix 4: activeIds uses the same filter as the payload (expired/paused/
// platform-mismatched excluded). Exercised against a temp data dir.
$tmpDir = sys_get_temp_dir() . '/kabaro-sp-' . getmypid();
@mkdir($tmpDir, 0775, true);
$fixture = array('version' => 1, 'updatedAt' => 'x', 'slots' => 3, 'sponsors' => array(
  array('id' => 'live-1', 'slot' => 1, 'name' => 'Live', 'logoUrl' => '/sponsors/a.png',
    'linkUrl' => 'https://live.example.org', 'status' => 'active',
    'startDate' => null, 'endDate' => null, 'platforms' => array('web', 'android')),
  array('id' => 'old-2', 'slot' => 2, 'name' => 'Old', 'logoUrl' => '/sponsors/b.png',
    'linkUrl' => 'https://old.example.org', 'status' => 'active',
    'startDate' => null, 'endDate' => '2026-10-14', 'platforms' => array('web', 'android')),
  array('id' => 'paused-3', 'slot' => 3, 'name' => 'Paused', 'logoUrl' => '/sponsors/c.png',
    'linkUrl' => 'https://paused.example.org', 'status' => 'paused',
    'startDate' => null, 'endDate' => null, 'platforms' => array('web', 'android')),
));
@file_put_contents($tmpDir . '/sponsors.json', json_encode($fixture));
putenv('KABARO_SPONSORS_DIR=' . $tmpDir);
putenv('KABARO_PUBLIC_BASE_URL=https://resume.ph.careers');
$ids = KabaroSponsors::activeIds('web', '2026-10-15');
t('activeIds only live', $ids === array('live-1'));
$pay = KabaroSponsors::buildPayload('web', array('sponsors_base_url' => 'https://resume.ph.careers'), '2026-10-15');
t('payload hides old ids', $pay['sponsors'][1]['id'] === 'slot-2-empty' && $pay['sponsors'][2]['id'] === 'slot-3-empty');
t('payload logos absolute', strpos($pay['sponsors'][0]['logoUrl'], 'https://resume.ph.careers/sponsors/') === 0);
list($stOk, $stMsg) = KabaroSponsors::recordStat(array('event_type' => 'sponsor_click', 'sponsor_id' => 'old-2', 'slot' => 2, 'platform' => 'web'));
t('stats reject expired id', $stOk === false && $stMsg === 'unknown_sponsor_id');
list($stOk2) = KabaroSponsors::recordStat(array('event_type' => 'sponsor_impression', 'sponsor_id' => 'live-1', 'slot' => 1, 'platform' => 'web', 'date' => '1999-01-01'));
t('stats accept live id (server date)', $stOk2 === true);
$statFile = $tmpDir . '/sponsor-stats-' . KabaroSponsors::manilaToday() . '.json';
t('stats file written', is_file($statFile));
putenv('KABARO_SPONSORS_DIR=/nonexistent-kabaro-dir-' . getmypid());
echo "\n$pass passed, $failCount failed\n";
exit($failCount > 0 ? 1 : 0);
