<?php
/**
 * Kabaro QA Seeder — generate anonymized operational data for staging/QA.
 *
 * Usage:
 *   php -d extension=pdo_sqlite -d extension=sqlite3 backend/bin/seed-staging.php
 *
 * Generates:
 *   - 50+ PII-free analytics_events records (derived buckets only)
 *   - A test partner API key (printed once)
 *   - Seeded partner_quota_usage to test rate limiting
 *
 * ALL data is synthetic and contains NO personal information.
 */

// Web-execution guard: CLI only (defense in depth on a shared docroot).
if (PHP_SAPI !== 'cli') { http_response_code(404); exit("Not found\n"); }

putenv('KABARO_DEV_DB=sqlite');
$cfg = require __DIR__ . '/../lib/config.php';
require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/analytics.php';
require __DIR__ . '/../lib/partner.php';

$pdo = KabaroDb::connect($cfg);
if (!$pdo) { fwrite(STDERR, "DB unavailable — ensure SQLite extensions are loaded.\n"); exit(1); }

// ── Synthetic data pools (derived buckets only — no PII) ─────────────────
$ranks = array('Chief Mate', '2nd Officer', '3rd Officer', 'Chief Engineer', '2nd Engineer', 'Bosun', 'AB Seafarer', 'Oiler');
$countries = array('Philippines', 'India', 'Ukraine', 'Indonesia', 'China', 'Turkey', 'Russia', 'Myanmar');
$expBuckets = array('0-2_years', '2-5_years', '5-10_years', '10-15_years', '15+_years');
$vessels = array('Bulk Carrier', 'Container Ship', 'Tanker', 'General Cargo', 'Ro-Ro', 'LNG Carrier', 'Passenger Ship', 'Offshore Supply');
// Generate dates within the last 90 days so they fall inside the default
// reporting window used by publicInsights() (which filters to since = -90 days).
$endDate = time();
$startDate = strtotime('-85 days');

$totalEvents = 0;

// Generate uneven distribution so some buckets are below k=50 (suppressed)
// and others are above k=50 (visible) — this tests the k-anonymity logic.
$distribution = array(
  // Above-threshold bucket — should be visible in reports (n >= 50)
  array('rank' => 'Chief Mate', 'country' => 'Philippines', 'exp' => '10-15_years', 'vessel' => 'Bulk Carrier', 'count' => 65),
  array('rank' => '2nd Officer', 'country' => 'India', 'exp' => '5-10_years', 'vessel' => 'Container Ship', 'count' => 52),
  // Below-threshold bucket — should be suppressed (null) in reports (n < 50)
  array('rank' => 'Chief Engineer', 'country' => 'Ukraine', 'exp' => '15+_years', 'vessel' => 'Tanker', 'count' => 40),
  array('rank' => '3rd Officer', 'country' => 'Indonesia', 'exp' => '2-5_years', 'vessel' => 'General Cargo', 'count' => 25),
  array('rank' => 'Bosun', 'country' => 'China', 'exp' => '0-2_years', 'vessel' => 'Ro-Ro', 'count' => 12),
  // Another below-threshold bucket
  array('rank' => 'Oiler', 'country' => 'Turkey', 'exp' => '0-2_years', 'vessel' => 'Offshore Supply', 'count' => 8),
);

foreach ($distribution as $bucket) {
  for ($i = 0; $i < $bucket['count']; $i++) {
    $event = array(
      'event_type'     => 'verification_completed',
      'rank_class'     => $bucket['rank'],
      'country_bucket' => $bucket['country'],
      'exp_bucket'     => $bucket['exp'],
      'vessel_type'    => $bucket['vessel'],
      'event_at'       => date('Y-m-d', rand($startDate, $endDate)),
    );
    KabaroAnalytics::recordEvent($pdo, $event);
    $totalEvents++;
  }
  echo "  {$bucket['rank']} | {$bucket['country']} | {$bucket['exp']} | {$bucket['vessel']}: {$bucket['count']} records\n";
}

echo "\nTotal analytics_events inserted: $totalEvents\n";

// ── Create test partner ──────────────────────────────────────────────────
$partner = KabaroPartner::createPartner($pdo, 'QA Test Partner', 5);
echo "\n=== TEST PARTNER CREATED ===\n";
echo "  partner_id:       {$partner['partner_id']}\n";
echo "  api_key:          {$partner['api_key']}\n";
echo "  quota/quarter:    {$partner['quota_per_quarter']}\n";
echo "  SAVE THIS KEY — it will not be shown again.\n";

// ── Seed quota usage to test rate limiting ───────────────────────────────
// Pre-fill 3 of 5 quota slots so only 2 more requests will succeed before 429.
for ($i = 0; $i < 3; $i++) {
  KabaroPartner::incrementUsage($pdo, $partner['partner_id']);
}
echo "\nPre-seeded partner_quota_usage: 3/5 queries used this quarter.\n";
echo "  → Only 2 more /api/partner/report requests will succeed before 429.\n";

// ── Verify k-anonymity ──────────────────────────────────────────────────
echo "\n=== K-ANONYMITY VERIFICATION ===\n";
$insights = KabaroAnalytics::publicInsights($pdo);
foreach ($insights['rank_availability'] as $rank => $count) {
  $status = is_null($count) ? 'SUPPRESSED (below k=50)' : "visible: $count";
  echo "  $rank: $status\n";
}

echo "\nSeeding complete. Test the partner endpoint with:\n";
echo "  curl -H 'X-API-Key: {$partner['api_key']}' http://localhost:8091/api/partner/quota\n";
echo "  curl -X POST -H 'X-API-Key: {$partner['api_key']}' -H 'Content-Type: application/json' -d '{\"report_type\":\"rank_availability\"}' http://localhost:8091/api/partner/report\n";
