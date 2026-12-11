<?php
/**
 * Kabaro Partner — API key management, authentication, and quarterly quota.
 *
 * Partners access anonymized workforce analytics via /api/partner/report.
 * Each partner gets an API key (stored ONLY as SHA-256 hash), a quarterly
 * query quota (default 100), and strict 429 rate limiting when exceeded.
 */

if (!date_default_timezone_set('UTC')) {
  date_default_timezone_set('UTC');
}

class KabaroPartner {
  const DEFAULT_QUARTERLY_QUOTA = 100;

  public static function hashKey ($apiKey) {
    return hash('sha256', (string) $apiKey);
  }

  public static function quarterKey ($timestamp = null) {
    $ts = is_numeric($timestamp) ? (int) $timestamp : time();
    return date('Y', $ts) . '-Q' . (int) ceil((int) date('n', $ts) / 3);
  }

  public static function authenticate ($pdo, $apiKey) {
    if (!is_string($apiKey) || strlen($apiKey) < 16) {
      return array('ok' => false, 'error' => 'Invalid API key format', 'code' => 401);
    }
    $hash = self::hashKey($apiKey);
    $st = $pdo->prepare('SELECT partner_id, partner_name, quota_per_quarter, status FROM partner_keys WHERE api_key_hash = ?');
    $st->execute(array($hash));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) return array('ok' => false, 'error' => 'Unknown API key', 'code' => 401);
    if ((string) $row['status'] !== 'active') return array('ok' => false, 'error' => 'API key suspended', 'code' => 403);

    $quota = self::getQuotaRemaining($pdo, $row['partner_id'], (int) $row['quota_per_quarter']);
    return array(
      'ok' => true, 'partner_id' => $row['partner_id'], 'partner_name' => $row['partner_name'],
      'quota_per_quarter' => (int) $row['quota_per_quarter'],
      'quota_used' => $quota['used'], 'quota_remaining' => $quota['remaining'],
    );
  }

  public static function getQuotaRemaining ($pdo, $partnerId, $quotaPerQuarter) {
    $qkey = self::quarterKey();
    $st = $pdo->prepare('SELECT query_count FROM partner_quota_usage WHERE partner_id = ? AND quarter_key = ?');
    $st->execute(array($partnerId, $qkey));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    $used = $row ? (int) $row['query_count'] : 0;
    return array('quarter' => $qkey, 'used' => $used, 'remaining' => max(0, $quotaPerQuarter - $used), 'limit' => $quotaPerQuarter);
  }

  public static function hasQuota ($pdo, $partnerId, $quotaPerQuarter) {
    return self::getQuotaRemaining($pdo, $partnerId, $quotaPerQuarter)['remaining'] > 0;
  }

  /**
   * Increment a partner's query count for the current quarter.
   * Uses INSERT ... ON DUPLICATE KEY UPDATE (MySQL) with SQLite fallback.
   */
  public static function incrementUsage ($pdo, $partnerId) {
    $qkey = self::quarterKey();
    try {
      $sql = 'INSERT INTO partner_quota_usage (partner_id, quarter_key, query_count, last_query_at) VALUES (?, ?, 1, CURRENT_TIMESTAMP) '
           . 'ON DUPLICATE KEY UPDATE query_count = query_count + 1, last_query_at = CURRENT_TIMESTAMP';
      $st = $pdo->prepare($sql);
      $st->execute(array($partnerId, $qkey));
    } catch (Throwable $e) {
      // SQLite fallback
      $check = $pdo->prepare('SELECT query_count FROM partner_quota_usage WHERE partner_id = ? AND quarter_key = ?');
      $check->execute(array($partnerId, $qkey));
      if ($check->fetch(PDO::FETCH_ASSOC)) {
        $upd = $pdo->prepare('UPDATE partner_quota_usage SET query_count = query_count + 1, last_query_at = CURRENT_TIMESTAMP WHERE partner_id = ? AND quarter_key = ?');
        $upd->execute(array($partnerId, $qkey));
      } else {
        $ins = $pdo->prepare('INSERT INTO partner_quota_usage (partner_id, quarter_key, query_count) VALUES (?, ?, 1)');
        $ins->execute(array($partnerId, $qkey));
      }
    }
    return true;
  }

  /**
   * Create a new partner. Returns partner_id + api_key (shown ONCE).
   */
  public static function createPartner ($pdo, $name, $quotaPerQuarter = 0) {
    $id = self::uuid4();
    $key = 'kb_' . bin2hex(random_bytes(24));
    $hash = self::hashKey($key);
    $quota = $quotaPerQuarter > 0 ? (int) $quotaPerQuarter : self::DEFAULT_QUARTERLY_QUOTA;
    $st = $pdo->prepare('INSERT INTO partner_keys (partner_id, api_key_hash, partner_name, quota_per_quarter) VALUES (?, ?, ?, ?)');
    $st->execute(array($id, $hash, (string) $name, $quota));
    return array('partner_id' => $id, 'api_key' => $key, 'quota_per_quarter' => $quota);
  }

  private static function uuid4 () {
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return sprintf('%s-%s-%s-%s-%s', bin2hex(substr($b, 0, 4)), bin2hex(substr($b, 4, 2)),
      bin2hex(substr($b, 6, 2)), bin2hex(substr($b, 8, 2)), bin2hex(substr($b, 10, 6)));
  }
}
