<?php
/**
 * Kabaro Sponsors - file-based single source of truth (no DB).
 *
 * DATA LOCATION (verified against deployed docroot layout):
 *   Deployed docroot contains: index.html, assets/, api/index.php,
 *   lib/sponsors.php. lib/ is a DIRECT child of the docroot, so
 *   dirname(__DIR__) === docroot. KABARO_SPONSORS_DIR defaults to ONE LEVEL
 *   ABOVE the docroot (outside the web root, not web-reachable):
 *     <parent-of-docroot>/kabaro-sponsors-data/sponsors.json
 *   Override with env KABARO_SPONSORS_DIR (absolute path).
 *   Logos stay INSIDE the docroot at <docroot>/sponsors/ (must be served).
 * DEV fallback: backend/data/sponsors.json (gitignored). NEVER the example.
 *
 * Dates are evaluated in Asia/Manila. ETag is computed from the FILTERED
 * response body + Manila date, so expiry flips the ETag even when the
 * file is unchanged. Error fallbacks use Cache-Control: no-store.
 */
class KabaroSponsors {
  const SLOTS = 3;
  const CACHE_TTL = 300;
  const RL_WINDOW = 60;
  const RL_MAX_READ = 120;
  const RL_MAX_WRITE = 30;
  public static function dataDir () {
    $env = getenv('KABARO_SPONSORS_DIR');
    if (is_string($env) && $env !== '') return rtrim($env, '/\\');
    return dirname(dirname(__DIR__)) . '/kabaro-sponsors-data';
  }
  public static function isDevMode () {
    if (getenv('KABARO_DEV_DB') === 'sqlite') return true;
    $flag = getenv('KABARO_DEV_MODE');
    return ($flag === '1' || strtolower((string) $flag) === 'true');
  }
  public static function filePath () {
    $p = self::dataDir() . '/sponsors.json';
    if (is_file($p) && is_readable($p)) return $p;
    // DEV-ONLY fallback: repo backend/data/sponsors.json. Never in prod,
    // and NEVER the example file.
    if (!self::isDevMode()) return null;
    $dev = __DIR__ . '/../data/sponsors.json';
    if (is_file($dev) && is_readable($dev)
      && strpos($dev, 'sponsors.example.json') === false) return $dev;
    return null;
  }
  public static function corsOrigins () {
    $prod = array('https://resume.ph.careers');
    if (self::isDevMode()) {
      return array_merge($prod, array('http://localhost:3000', 'http://localhost:8091'));
    }
    return $prod;
  }
  public static function baseUrl ($cfg) {
    $b = '';
    if (is_array($cfg) && isset($cfg['sponsors_base_url'])) $b = (string) $cfg['sponsors_base_url'];
    if ($b === '') $b = (string) getenv('KABARO_PUBLIC_BASE_URL');
    $b = rtrim(trim($b), '/');
    if ($b === '' || strpos($b, 'https://') !== 0) return '';
    $parts = parse_url($b);
    if (!is_array($parts) || empty($parts['host'])) return '';
    return $b;
  }
  public static function isHttpsUrl ($u) {
    if (!is_string($u) || strpos($u, 'https://') !== 0) return false;
    $p = parse_url($u);
    return is_array($p) && !empty($p['host']);
  }
  public static function isLogoPath ($p) {
    if (!is_string($p) || $p === '') return false;
    if (strpos($p, '/sponsors/') !== 0) return false;
    if (strpos($p, '..') !== false) return false;
    return (bool) preg_match('/\.(png|webp|svg|jpe?g)$/i', $p);
  }
  public static function manilaToday ($ts = null) {
    $t = ($ts === null) ? time() : (int) $ts;
    $dt = new DateTime('@' . $t);
    $dt->setTimezone(new DateTimeZone('Asia/Manila'));
    return $dt->format('Y-m-d');
  }
  public static function loadRaw (&$error = null) {
    $error = null;
    $path = self::filePath();
    if ($path === null) { $error = 'missing'; return null; }
    $raw = @file_get_contents($path);
    if (!is_string($raw) || $raw === '') { $error = 'unreadable'; return null; }
    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data['sponsors']) || !is_array($data['sponsors'])) { $error = 'malformed'; return null; }
    return $data;
  }
  public static function buildPayload ($platform, $cfg = null, $today = null) {
    $platform = ($platform === 'android') ? 'android' : 'web';
    if ($today === null) $today = self::manilaToday();
    $err = null;
    $raw = self::loadRaw($err);
    $ok = is_array($raw);
    $version = ($ok && isset($raw['version'])) ? (int) $raw['version'] : 1;
    $updatedAt = ($ok && isset($raw['updatedAt'])) ? (string) $raw['updatedAt'] : gmdate('Y-m-d\TH:i:s\Z');
    $slots = ($ok && isset($raw['slots'])) ? max(1, min(6, (int) $raw['slots'])) : self::SLOTS;
    $bySlot = array();
    if ($ok) {
      foreach ($raw['sponsors'] as $s) {
        if (!is_array($s)) continue;
        $slot = isset($s['slot']) ? (int) $s['slot'] : 0;
        if ($slot < 1 || $slot > $slots || isset($bySlot[$slot])) continue;
        $bySlot[$slot] = $s;
      }
    }
    $cfgArr = is_array($cfg) ? $cfg : (isset($GLOBALS['KABARO_CONFIG']) ? $GLOBALS['KABARO_CONFIG'] : array());
    $base = self::baseUrl($cfgArr);
    $out = array();
    $open = 0;
    for ($slot = 1; $slot <= $slots; $slot++) {
      $s = isset($bySlot[$slot]) ? $bySlot[$slot] : null;
      if (!self::isActiveFor($s, $platform, $today)) {
        // Empty shape: generic id only. NEVER expose the old sponsor id for
        // expired/paused/empty slots.
        $open++;
        $out[] = array('id' => ('slot-' . $slot . '-empty'), 'slot' => $slot, 'name' => '', 'logoUrl' => '', 'linkUrl' => '', 'tagline' => '', 'order' => $slot);
        continue;
      }
      $logo = (string) $s['logoUrl'];
      $e = array('id' => substr((string) $s['id'], 0, 64), 'slot' => $slot,
        'name' => substr((string) $s['name'], 0, 60),
        'logoUrl' => ($base !== '' && self::isLogoPath($logo)) ? ($base . $logo) : $logo,
        'linkUrl' => (string) $s['linkUrl'],
        'tagline' => substr((string) (isset($s['tagline']) ? $s['tagline'] : ''), 0, 90),
        'order' => isset($s['order']) ? (int) $s['order'] : $slot);
      if (isset($s['credential']) && is_string($s['credential']) && $s['credential'] !== '') {
        $e['credential'] = substr($s['credential'], 0, 80);
      }
      $out[] = $e;
    }
    usort($out, function ($a, $b) { return $a['slot'] - $b['slot']; });
    return array('version' => $version, 'updatedAt' => $updatedAt, 'slots' => $slots, 'openSlots' => $open, 'sponsors' => $out, '_ok' => $ok, '_today' => $today);
  }
  public static function isActiveFor ($s, $platform, $today) {
    if (!is_array($s)) return false;
    if ((string) ($s['status'] ?? '') !== 'active') return false;
    if (empty($s['name']) || empty($s['linkUrl'])) return false;
    if (!self::isHttpsUrl((string) $s['linkUrl'])) return false;
    if (!empty($s['logoUrl']) && !self::isLogoPath((string) $s['logoUrl'])) return false;
    if (!isset($s['id']) || !preg_match('/^[a-z0-9-]{1,64}$/', (string) $s['id'])) return false;
    $plats = (isset($s['platforms']) && is_array($s['platforms'])) ? $s['platforms'] : array('web', 'android');
    if (!in_array($platform, $plats, true)) return false;
    $st = isset($s['startDate']) ? $s['startDate'] : null;
    $en = isset($s['endDate']) ? $s['endDate'] : null;
    if (is_string($st) && $st !== '' && $st > $today) return false;
    if (is_string($en) && $en !== '' && $en < $today) return false;
    return true;
  }
  public static function etagFor ($payload) {
    $body = $payload;
    unset($body['_ok'], $body['_today']);
    $today = isset($payload['_today']) ? (string) $payload['_today'] : self::manilaToday();
    return '"' . sha1(json_encode($body) . '|' . $today) . '"';
  }
  public static function knownIds ($platform) {
    $err = null;
    $raw = self::loadRaw($err);
    $ids = array();
    if (!is_array($raw)) return $ids;
    foreach ($raw['sponsors'] as $s) {
      if (!is_array($s) || !isset($s['id'])) continue;
      if ((string) ($s['status'] ?? '') !== 'active') continue;
      $plats = (isset($s['platforms']) && is_array($s['platforms'])) ? $s['platforms'] : array('web', 'android');
      if (!in_array($platform, $plats, true)) continue;
      $ids[] = (string) $s['id'];
    }
    return $ids;
  }
  public static function normalizeEtag ($etag) {
    $e = trim((string) $etag);
    // Strip surrounding quotes: PHP's SAPI (and some proxies) deliver
    // If-None-Match without the quotes that the ETag header carries.
    if (strlen($e) >= 2 && $e[0] === '"' && substr($e, -1) === '"') $e = substr($e, 1, -1);
    if (stripos($e, 'W/') === 0) $e = trim(substr($e, 2));
    // Quotes may be exposed again after stripping W/
    if (strlen($e) >= 2 && $e[0] === '"' && substr($e, -1) === '"') $e = substr($e, 1, -1);
    $e = preg_replace('/-gzip"?$/', '', $e);
    return $e;
  }
  public static function activeIds ($platform, $today = null) {
    if ($today === null) $today = self::manilaToday();
    $err = null;
    $raw = self::loadRaw($err);
    $ids = array();
    if (!is_array($raw)) return $ids;
    foreach ($raw['sponsors'] as $s) {
      if (!is_array($s) || !isset($s['id'])) continue;
      if (!self::isActiveFor($s, $platform, $today)) continue;
      $ids[] = (string) $s['id'];
    }
    return $ids;
  }
  // Rate limit: short-lived hashed keys that auto-expire. Only
  // sha256(ip|route) is used as a filename; raw IPs never touch disk.
  public static function rateLimitCheck ($ip, $route, $max, &$retryAfter) {
    $retryAfter = 0;
    $dir = self::dataDir() . '/ratelimit';
    if (!is_dir($dir)) {
      $dev = __DIR__ . '/../.data/ratelimit';
      $dir = is_dir(dirname(self::dataDir())) ? $dir : $dev;
      if (!is_dir($dir)) @mkdir($dir, 0775, true);
    }
    $key = hash('sha256', 'kabaro-sponsors|' . $route . '|' . $ip);
    $file = $dir . '/' . $key . '.json';
    foreach ((array) @glob($dir . '/*.json') as $sib) {
      $c = @json_decode(@file_get_contents($sib), true);
      if (is_array($c) && isset($c['expires']) && (int) $c['expires'] < time()) { @unlink($sib); break; }
    }
    $fp = @fopen($file, 'c+');
    if (!$fp) return true;
    if (!flock($fp, LOCK_EX)) { fclose($fp); return true; }
    $now = time();
    $state = array('count' => 0, 'window_start' => $now, 'expires' => $now + self::RL_WINDOW * 2);
    rewind($fp);
    $raw = stream_get_contents($fp);
    if (is_string($raw) && $raw !== '') { $d = json_decode($raw, true); if (is_array($d)) $state = array_merge($state, $d); }
    if (isset($state['expires']) && (int) $state['expires'] < $now) { $state = array('count' => 0, 'window_start' => $now, 'expires' => $now + self::RL_WINDOW * 2); }
    elseif ($now - (int) $state['window_start'] >= self::RL_WINDOW) { $state['count'] = 0; $state['window_start'] = $now; }
    $state['count'] = (int) $state['count'] + 1;
    $state['expires'] = $now + self::RL_WINDOW * 2;
    $allowed = $state['count'] <= (int) $max;
    if (!$allowed) $retryAfter = max(1, (int) $state['window_start'] + self::RL_WINDOW - $now);
    rewind($fp); ftruncate($fp, 0); fwrite($fp, json_encode($state));
    flock($fp, LOCK_UN); fclose($fp);
    return $allowed;
  }
  public static function recordStat ($body, $platformHint = 'web') {
    $type = isset($body['event_type']) ? (string) $body['event_type'] : '';
    if ($type !== 'sponsor_impression' && $type !== 'sponsor_click') return array(false, 'unsupported_event');
    $sid = isset($body['sponsor_id']) ? (string) $body['sponsor_id'] : '';
    if (!preg_match('/^[a-z0-9-]{1,64}$/', $sid)) return array(false, 'bad_sponsor_id');
    $slot = isset($body['slot']) ? (int) $body['slot'] : 0;
    if ($slot < 1 || $slot > 6) return array(false, 'bad_slot');
    $plat = isset($body['platform']) ? (string) $body['platform'] : $platformHint;
    if ($plat !== 'web' && $plat !== 'android') return array(false, 'bad_platform');
    // Accept ONLY ids currently ACTIVE for the given platform (same filter
    // + Manila date as the public payload). Expired/paused/mismatched rejected.
    $ids = self::activeIds($plat);
    if (!in_array($sid, $ids, true)) return array(false, 'unknown_sponsor_id');
    $dir = self::dataDir();
    if (!is_dir($dir)) {
      $dir = __DIR__ . '/../.data/sponsor-stats';
      if (!is_dir($dir)) @mkdir($dir, 0775, true);
    }
    $date = self::manilaToday();
    $fp = @fopen($dir . '/sponsor-stats-' . $date . '.json', 'c+');
    if (!$fp) return array(false, 'unavailable');
    if (!flock($fp, LOCK_EX)) { fclose($fp); return array(false, 'unavailable'); }
    rewind($fp);
    $raw = stream_get_contents($fp);
    $data = array();
    if (is_string($raw) && $raw !== '') { $d = json_decode($raw, true); if (is_array($d)) $data = $d; }
    if (!isset($data[$sid]) || !is_array($data[$sid])) $data[$sid] = array();
    $key = ($type === 'sponsor_click') ? 'click' : 'impression';
    if (!isset($data[$sid][$key]) || !is_array($data[$sid][$key])) $data[$sid][$key] = array('web' => 0, 'android' => 0);
    $data[$sid][$key][$plat] = (int) $data[$sid][$key][$plat] + 1;
    rewind($fp); ftruncate($fp, 0); fwrite($fp, json_encode($data, JSON_UNESCAPED_SLASHES));
    flock($fp, LOCK_UN); fclose($fp);
    return array(true, 'ok');
  }

}
