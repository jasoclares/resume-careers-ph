<?php
/**
 * Validate backend/data/sponsors.json before upload.
 * Usage: php backend/bin/validate-sponsors.php [path]
 * Exit 0 = valid, 1 = errors. Warnings do not fail.
 */
$path = isset($argv[1]) ? $argv[1] : (__DIR__ . '/../data/sponsors.json');
$errors = array();
$warnings = array();
$fail = function ($m) use (&$errors) { $errors[] = $m; };
$warn = function ($m) use (&$warnings) { $warnings[] = $m; };
if (!is_file($path)) { fwrite(STDERR, "ERROR: file not found: $path\n"); exit(1); }
$raw = file_get_contents($path);
$data = json_decode($raw, true);
if (!is_array($data)) { fwrite(STDERR, "ERROR: invalid JSON\n"); exit(1); }
if (!isset($data['sponsors']) || !is_array($data['sponsors'])) $fail('missing sponsors[] array');
$slots = isset($data['slots']) ? (int) $data['slots'] : 3;
if ($slots < 1 || $slots > 6) $fail('slots must be 1-6');
$seenSlot = array();
$seenId = array();
$repoRoot = dirname(__DIR__, 2);
foreach ((array) ($data['sponsors'] ?? array()) as $i => $s) {
  $tag = "sponsors[$i]";
  if (!is_array($s)) { $fail("$tag: not an object"); continue; }
  $slot = isset($s['slot']) ? (int) $s['slot'] : 0;
  if ($slot < 1 || $slot > $slots) $fail("$tag: slot 1-$slots required");
  elseif (isset($seenSlot[$slot])) $fail("$tag: duplicate slot $slot");
  else $seenSlot[$slot] = true;
  $id = isset($s['id']) ? (string) $s['id'] : '';
  if (!preg_match('/^[a-z0-9-]{1,64}$/', $id)) $fail("$tag: id must match ^[a-z0-9-]{1,64}$");
  elseif (isset($seenId[$id])) $fail("$tag: duplicate id $id");
  else $seenId[$id] = true;
  $st = isset($s['status']) ? (string) $s['status'] : '';
  if (!in_array($st, array('active', 'empty', 'paused'), true)) $fail("$tag: status must be active|empty|paused");
  foreach (array('startDate', 'endDate') as $dk) {
    $d = isset($s[$dk]) ? $s[$dk] : null;
    if ($d !== null && $d !== '' && (!is_string($d) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || strtotime($d) === false)) $fail("$tag: $dk must be YYYY-MM-DD or null");
  }
  if (isset($s['startDate'], $s['endDate']) && is_string($s['startDate']) && is_string($s['endDate']) && $s['startDate'] !== '' && $s['endDate'] !== '' && $s['startDate'] > $s['endDate']) $fail("$tag: startDate > endDate");
  $plats = isset($s['platforms']) ? $s['platforms'] : null;
  if (!is_array($plats) || count($plats) === 0) $fail("$tag: platforms must be a non-empty array");
  else foreach ($plats as $p) if ($p !== 'web' && $p !== 'android') $fail("$tag: bad platform $p");
  if ($st === 'active') {
    if (empty($s['name']) || strlen((string) $s['name']) > 60) $fail("$tag: active requires name 1-60 chars");
    $lu = isset($s['linkUrl']) ? (string) $s['linkUrl'] : '';
    if (strpos($lu, 'https://') !== 0 || empty(parse_url($lu, PHP_URL_HOST))) $fail("$tag: linkUrl must be https:// with host");
    // Fake-data safety: non-example files must not ship example.com links
    // or placeholder credentials. The committed example file is exempt.
    $isExample = (strpos($path, 'sponsors.example.json') !== false);
    if (!$isExample && stripos($lu, 'example.com') !== false) $fail("$tag: linkUrl must not contain example.com (fake data)");
    $cred = isset($s['credential']) ? (string) $s['credential'] : '';
    if (!$isExample && $cred !== '' && (strpos($cred, 'XXX') !== false || stripos($cred, 'FAKE') !== false)) {
      $fail("$tag: credential looks like a placeholder (XXX/FAKE)");
    }
    $lo = isset($s['logoUrl']) ? (string) $s['logoUrl'] : '';
    if ($lo !== '') {
      if (strpos($lo, '/sponsors/') !== 0 || strpos($lo, '..') !== false || !preg_match('/\.(png|webp|svg|jpe?g)$/i', $lo)) $fail("$tag: logoUrl must be /sponsors/*.(png|webp|svg|jpg)");
      else {
        foreach (array($repoRoot . '/public' . $lo, $repoRoot . $lo) as $cand) {
          if (is_file($cand)) {
            if (filesize($cand) > 153600) $fail("$tag: logo exceeds 150 KB: $cand");
            break;
          }
        }
        if (empty($s['credential'])) $warn("$tag: missing credential (DMW/MARINA) for active sponsor");
      }
    }
    if (isset($s['tagline']) && strlen((string) $s['tagline']) > 90) $fail("$tag: tagline max 90 chars");
  }
}
for ($k = 1; $k <= $slots; $k++) if (!isset($seenSlot[$k])) $fail("missing record for slot $k");
foreach ($warnings as $w) fwrite(STDERR, "WARN: $w\n");
foreach ($errors as $e) fwrite(STDERR, "ERROR: $e\n");
if (count($errors) > 0) { fwrite(STDERR, count($errors) . " error(s)\n"); exit(1); }
echo "OK: sponsors.json valid (" . count($seenSlot) . " slots)\n";
