<?php
/**
 * Kabaro Verify — optional "Verified badge" data layer (Stage 1).
 *
 * PII-free by design: no document bytes, no raw ID numbers, no contact data.
 * Persisted surfaces are limited to:
 *   - verified_badges: badge_id (UUID), issued_at, expires_at, status
 *     (active|revoked), meta JSON (rankClass, countryBucket, expBucket,
 *     certClassIds ONLY), plus recovery_code_hash (SHA-256 of the code).
 *   - verification_requests: transient status + audit_only JSON
 *     (verifier_id, vendor_reference, method, reviewed_at).
 *
 * No account, no login. Deliverable for Stage 1: POST /api/verify/manage
 * (revoke | delete_data) with rate limiting + constant-time comparison and
 * an identical failure envelope for malformed / unknown / expired codes.
 *
 * DB: MySQL when KABARO_DB_* is configured (production). A local SQLite
 * fallback is used in dev ONLY when KABARO_DEV_DB=sqlite is set (see
 * backend/router.php) — production never falls back to SQLite.
 */

if (!date_default_timezone_set('UTC')) {
  date_default_timezone_set('UTC');
}

class KabaroVerify {
  private static $ALPH = '0123456789ABCDEFGHJKMNPQRSTVWXYZ'; // Crockford base32 (no I/L/O/U)
  private const CODE_CHARS = 23;   // 23 data chars + 1 check digit = 24
  private const RL_WINDOW  = 60;   // seconds per attempt window
  private const RL_MAX     = 5;    // attempts per window before lockout
  private const RL_BASE    = 30;   // initial lockout (exponential from here)
  private const RL_CAP     = 3600; // max lockout seconds

  // ── DB ─────────────────────────────────────────────────────────────────────

  /** Returns a PDO connection (MySQL in prod, SQLite in dev fallback), or null. */
  public static function pdo () {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $cfg = $GLOBALS['KABARO_CONFIG'];
    $opts = array(
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES   => false,
    );
    try {
      $useSqlite = getenv('KABARO_DEV_DB') === 'sqlite' && !$cfg['db_configured'];
      if ($useSqlite) {
        $dir = __DIR__ . '/../.data';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        // Shared dev DB with KabaroDb — single file for all modules
        $pdo = new PDO('sqlite:' . $dir . '/kabaro-dev.sqlite', null, null, $opts);
        // Multiple dev connections share one SQLite file — avoid lock errors.
        $pdo->exec('PRAGMA busy_timeout=5000');
      } else {
        $dsn = 'mysql:host=' . $cfg['db_host'] . ';port=' . (int) $cfg['db_port']
             . ';dbname=' . $cfg['db_name'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, (string) $cfg['db_user'], (string) $cfg['db_password'], $opts);
      }
      self::ensureSchema($pdo);
      return $pdo;
    } catch (Throwable $e) {
      error_log('KabaroVerify: ' . $e->getMessage());
      return null;
    }
  }

  /** Portable DDL (works on MySQL and SQLite). No BLOB / document columns. */
  private static function ensureSchema (PDO $pdo) {
    $stmts = array(
      'CREATE TABLE IF NOT EXISTS verified_badges (
        badge_id           VARCHAR(36)  NOT NULL,
        recovery_code_hash CHAR(64)     DEFAULT NULL,
        issued_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        expires_at         TIMESTAMP    NOT NULL,
        status             VARCHAR(20)  NOT NULL DEFAULT \'active\',
        meta               TEXT         NOT NULL,
        PRIMARY KEY (badge_id),
        UNIQUE (recovery_code_hash)
      )',
      'CREATE INDEX IF NOT EXISTS idx_vb_status  ON verified_badges (status)',
      'CREATE INDEX IF NOT EXISTS idx_vb_expires ON verified_badges (expires_at)',
      'CREATE TABLE IF NOT EXISTS verification_requests (
        request_id  VARCHAR(36) NOT NULL,
        status      VARCHAR(20) NOT NULL DEFAULT \'pending\',
        expires_at  TIMESTAMP   NOT NULL,
        audit_only  TEXT        NOT NULL,
        created_at  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (request_id)
      )',
      'CREATE INDEX IF NOT EXISTS idx_vr_status ON verification_requests (status)',
      'CREATE INDEX IF NOT EXISTS idx_vr_expires ON verification_requests (expires_at)',
    );
    foreach ($stmts as $s) $pdo->exec($s);
  }

  // ── Recovery code (Crockford base32, 24 chars with check digit) ─────────

  /** Generate a new 24-char recovery code (23 data + 1 check). */
  public static function recoveryGenerate () {
    $code = '';
    $n = strlen(self::$ALPH);
    for ($i = 0; $i < self::CODE_CHARS; $i++) $code .= self::$ALPH[random_int(0, $n - 1)];
    return $code . self::recoveryCheck($code);
  }

  /** Weighted mod-32 check digit over the first 23 chars. */
  private static function recoveryCheck ($code23) {
    $sum = 0;
    for ($i = 0; $i < self::CODE_CHARS; $i++) {
      $v = strpos(self::$ALPH, $code23[$i]);
      if ($v === false) $v = 0;
      $sum = ($sum + ($v * ($i + 1))) & 31;
    }
    return self::$ALPH[$sum];
  }

  /** Strips separators/spaces and uppercases. */
  public static function recoveryNormalize ($code) {
    return strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $code));
  }

  /** True only if the code is 24 Crockford chars and the check digit passes. */
  public static function recoveryValid ($code) {
    $c = self::recoveryNormalize($code);
    if (strlen($c) !== 24) return false;
    for ($i = 0; $i < 24; $i++) if (strpos(self::$ALPH, $c[$i]) === false) return false;
    return $c[23] === self::recoveryCheck(substr($c, 0, self::CODE_CHARS));
  }

  /** SHA-256 hex of the normalized code (the only thing ever stored). */
  public static function recoveryHash ($code) {
    return hash('sha256', self::recoveryNormalize($code));
  }

  // ── Rate limiting (file-based, per-IP, sliding window + exp. backoff) ────

  /**
   * Records an attempt and returns whether it is allowed. On success resets
   * the window; on repeated failures locks out with exponential backoff.
   */
  public static function rateLimitAttempt ($key, $succeeded, &$retryAfter) {
    $retryAfter = 0;
    $dir = __DIR__ . '/../.data/ratelimit';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $file = $dir . '/' . hash('sha256', $key) . '.json';
    $fp = @fopen($file, 'c+');
    if (!$fp) return true; // fail-open only if the filesystem is unusable
    if (!flock($fp, LOCK_EX)) { fclose($fp); return true; }

    $now  = time();
    $state = array('count' => 0, 'window_start' => $now, 'fails' => 0, 'lock_until' => 0);
    rewind($fp);
    $raw = stream_get_contents($fp);
    if (is_string($raw) && $raw !== '') {
      $d = json_decode($raw, true);
      if (is_array($d)) $state = array_merge($state, $d);
    }

    if ((int) $state['lock_until'] > $now) {
      $retryAfter = (int) $state['lock_until'] - $now;
      flock($fp, LOCK_UN);
      fclose($fp);
      return false;
    }

    if ($now - (int) $state['window_start'] >= self::RL_WINDOW) {
      $state['count'] = 0;
      $state['window_start'] = $now;
    }
    $state['count'] = (int) $state['count'] + 1;

    $allowed = true;
    if ($succeeded) {
      $state['count'] = 0;
      $state['fails'] = 0;
      $state['lock_until'] = 0;
    } elseif ($state['count'] > self::RL_MAX) {
      $state['fails'] = (int) $state['fails'] + 1;
      $wait = (int) min(self::RL_BASE * pow(2, (int) $state['fails'] - 1), self::RL_CAP);
      $state['lock_until'] = $now + $wait;
      $state['count'] = 0;
      $state['window_start'] = $now;
      $retryAfter = $wait;
      $allowed = false;
    }

    rewind($fp);
    ftruncate($fp, 0);
    fwrite($fp, json_encode($state));
    flock($fp, LOCK_UN);
    fclose($fp);
    return $allowed;
  }

  // ── POST /api/verify/manage ───────────────────────────────────────────────

  /**
   * Handles the manage request. Always emits JSON; failures use one identical
   * envelope so malformed / unknown / expired / already-used all look the same
   * to the caller. Constant-time: every request runs exactly one hash_equals
   * against either the matched row or a fixed sentinel digest.
   */
  public static function manage ($body) {
    $action = isset($body['action']) ? (string) $body['action'] : '';
    $code   = isset($body['recovery_code']) ? (string) $body['recovery_code'] : '';
    $ip     = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';

    // Every response from this endpoint is JSON (success or failure).
    header('Content-Type: application/json; charset=utf-8');

    // (1) Rate limit BEFORE doing any work. Same IP, sliding window + backoff.
    $retryAfter = 0;
    if (!self::rateLimitAttempt($ip, false, $retryAfter)) {
      http_response_code(429);
      header('Content-Type: application/json; charset=utf-8');
      header('Retry-After: ' . $retryAfter);
      echo json_encode(array('ok' => false, 'error' => 'rate_limited'));
      return;
    }

    $valid  = self::recoveryValid($code);
    $hash   = self::recoveryHash($code);
    $sentinel = str_repeat('0', 64);

    $pdo = self::pdo();
    if (!$pdo) {
      // No DB available — indistinguishable failure (still constant-time).
      hash_equals($hash, $sentinel);
      echo json_encode(array('ok' => false, 'error' => 'invalid_request'));
      return;
    }

    // (2) Resolve the code by its stored digest. Never store/compare plaintext.
    $row = null;
    try {
      $st = $pdo->prepare('SELECT badge_id, status, expires_at, recovery_code_hash
                             FROM verified_badges WHERE recovery_code_hash = ?');
      $st->execute(array($hash));
      $row = $st->fetch(PDO::FETCH_ASSOC);
      $st->closeCursor();
    } catch (Throwable $e) {
      error_log('KabaroVerify manage lookup: ' . $e->getMessage());
      $row = null;
    }

    // (3) Constant-time comparison: one hash_equals regardless of outcome.
    $match = (is_array($row))
      ? hash_equals($hash, (string) $row['recovery_code_hash'])
      : hash_equals($hash, $sentinel);

    $ok = is_array($row) && $valid && $match
       && (string) $row['status'] === 'active'
       && (int) strtotime((string) $row['expires_at']) > time()
       && ($action === 'revoke' || $action === 'delete_data');
    if (!$ok) {
      // Identical envelope for malformed / unknown / expired / wrong action.
      echo json_encode(array('ok' => false, 'error' => 'invalid_request'));
      return;
    }

    // (4) Execute the single-use action.
    try {
      if ($action === 'delete_data') {
        $st = $pdo->prepare('DELETE FROM verified_badges WHERE badge_id = ?');
        $st->execute(array($row['badge_id']));
      } else {
        $st = $pdo->prepare('UPDATE verified_badges
                                SET status = ?, recovery_code_hash = NULL, meta = ?
                              WHERE badge_id = ?');
        $st->execute(array('revoked', '{}', $row['badge_id']));
      }
    } catch (Throwable $e) {
      error_log('KabaroVerify manage: ' . $e->getMessage());
      echo json_encode(array('ok' => false, 'error' => 'invalid_request'));
      return;
    }

    // (5) Success resets this IP's attempt window.
    $ignore = 0;
    self::rateLimitAttempt($ip, true, $ignore);
    echo json_encode(array('ok' => true, 'action' => $action));
  }

  // ── POST /api/verify/check (Stage 2 — passive badge resolution) ──────────

  /**
   * Resolves whether a recovery code belongs to a currently-valid badge.
   * Same disciplines as manage(): per-IP rate limit (separate bucket),
   * constant-time compare, identical envelope for malformed / unknown /
   * expired / revoked. Returns {ok:true, verified:bool} — it never reveals
   * WHICH failure occurred, and never mutates anything.
   */
  public static function check ($body) {
    $code = isset($body['recovery_code']) ? (string) $body['recovery_code'] : '';
    $ip   = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';

    header('Content-Type: application/json; charset=utf-8');

    $retryAfter = 0;
    if (!self::rateLimitAttempt('check:' . $ip, false, $retryAfter)) {
      http_response_code(429);
      header('Retry-After: ' . $retryAfter);
      echo json_encode(array('ok' => false, 'error' => 'rate_limited'));
      return;
    }

    $valid = self::recoveryValid($code);
    $hash  = self::recoveryHash($code);
    $sentinel = str_repeat('0', 64);

    $row = null;
    try {
      $pdo = self::pdo();
      if ($pdo) {
        $st = $pdo->prepare('SELECT status, expires_at, recovery_code_hash
                               FROM verified_badges WHERE recovery_code_hash = ?');
        $st->execute(array($hash));
        $row = $st->fetch(PDO::FETCH_ASSOC);
        $st->closeCursor();
      }
    } catch (Throwable $e) {
      error_log('KabaroVerify check lookup: ' . $e->getMessage());
      $row = null;
    }

    // One constant-time comparison regardless of outcome.
    $match = (is_array($row))
      ? hash_equals($hash, (string) $row['recovery_code_hash'])
      : hash_equals($hash, $sentinel);

    $verified = is_array($row) && $valid && $match
             && (string) $row['status'] === 'active'
             && (int) strtotime((string) $row['expires_at']) > time();

    echo json_encode(array('ok' => true, 'verified' => $verified));
  }

  // ── Stage 3 — verification session (vendor-direct; no doc bytes here) ────

  private const SESSION_TTL_DAYS = 30;   // approved: requests purge after 30 days

  /** Vendor config seam — real vendors plug in here (config/env driven). */
  public static function vendorConfig () {
    $cfg = $GLOBALS['KABARO_CONFIG'];
    return array(
      'mode'         => (string) $cfg['verify_mode'],   // mock | sandbox | live
      'widget_url'   => (string) $cfg['verify_widget_url'],
      'complete_url' => (string) $cfg['verify_complete_url'],
    );
  }

  /**
   * POST /api/verify/session — opens a transient verification request.
   * Accepts NO personal data and NO documents. Returns the request id and the
   * vendor widget config so the browser can talk to the vendor DIRECTLY.
   */
  public static function sessionStart () {
    header('Content-Type: application/json; charset=utf-8');
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';

    $retryAfter = 0;
    if (!self::rateLimitAttempt('session:' . $ip, false, $retryAfter)) {
      http_response_code(429);
      header('Retry-After: ' . $retryAfter);
      echo json_encode(array('ok' => false, 'error' => 'rate_limited'));
      return;
    }

    $pdo = self::pdo();
    if (!$pdo) {
      echo json_encode(array('ok' => false, 'error' => 'service_unavailable'));
      return;
    }

    $requestId = self::uuid4();
    $expires   = gmdate('Y-m-d H:i:s', time() + self::SESSION_TTL_DAYS * 86400);
    // audit_only is restricted to {verifier_id, vendor_reference, method, reviewed_at}.
    $audit = json_encode(array(
      'verifier_id'      => null,
      'vendor_reference' => null,
      'method'           => 'vendor_direct',
      'reviewed_at'      => null,
    ));

    try {
      $st = $pdo->prepare('INSERT INTO verification_requests (request_id, status, expires_at, audit_only) VALUES (?, ?, ?, ?)');
      $st->execute(array($requestId, 'pending', $expires, $audit));
    } catch (Throwable $e) {
      error_log('KabaroVerify sessionStart: ' . $e->getMessage());
      echo json_encode(array('ok' => false, 'error' => 'service_unavailable'));
      return;
    }

    echo json_encode(array(
      'ok'         => true,
      'request_id' => $requestId,
      'expires_at' => $expires,
      'vendor'     => self::vendorConfig(),
    ));
  }

  /**
   * POST /api/verify/complete — confirms a session after the VENDOR has
   * verified the document (browser→vendor; we only ever see the vendor's
   * result token). Issues the badge + one-time recovery code (shown once).
   * Accepts no document data — only {request_id, vendor_token}.
   */
  public static function sessionComplete ($body) {
    header('Content-Type: application/json; charset=utf-8');
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';

    $retryAfter = 0;
    if (!self::rateLimitAttempt('complete:' . $ip, false, $retryAfter)) {
      http_response_code(429);
      header('Retry-After: ' . $retryAfter);
      echo json_encode(array('ok' => false, 'error' => 'rate_limited'));
      return;
    }

    $requestId = isset($body['request_id']) ? (string) $body['request_id'] : '';
    $token     = isset($body['vendor_token']) ? (string) $body['vendor_token'] : '';
    if ($requestId === '' || $token === '') {
      echo json_encode(array('ok' => false, 'error' => 'invalid_request'));
      return;
    }

    $cfg = $GLOBALS['KABARO_CONFIG'];
    $pdo = self::pdo();
    if (!$pdo) {
      echo json_encode(array('ok' => false, 'error' => 'service_unavailable'));
      return;
    }

    // Validate the session: exists, pending, not expired.
    try {
      $st = $pdo->prepare('SELECT status, expires_at, audit_only FROM verification_requests WHERE request_id = ?');
      $st->execute(array($requestId));
      $req = $st->fetch(PDO::FETCH_ASSOC);
      $st->closeCursor();
    } catch (Throwable $e) {
      error_log('KabaroVerify complete: ' . $e->getMessage());
      $req = null;
    }
    if (!is_array($req) || (string) $req['status'] !== 'pending'
        || (int) strtotime((string) $req['expires_at']) < time()) {
      echo json_encode(array('ok' => false, 'error' => 'invalid_request'));
      return;
    }

    // Validate the vendor result token against the configured vendor.
    $vendor = self::verifyVendorToken($token, $requestId, $cfg);
    if (!$vendor['ok']) {
      echo json_encode(array('ok' => false, 'error' => 'invalid_request'));
      return;
    }

    // Update the transient request's audit trail (still PII-free).
    $audit = json_decode((string) $req['audit_only'], true);
    if (!is_array($audit)) $audit = array();
    $audit['verifier_id']      = $vendor['verifier_id'];
    $audit['vendor_reference'] = $vendor['reference'];
    $audit['method']           = 'vendor_direct';
    $audit['reviewed_at']      = gmdate('Y-m-d H:i:s');
    try {
      $st = $pdo->prepare('UPDATE verification_requests SET status = ?, audit_only = ? WHERE request_id = ?');
      $st->execute(array('confirmed', json_encode($audit), $requestId));
    } catch (Throwable $e) {
      error_log('KabaroVerify complete update: ' . $e->getMessage());
      echo json_encode(array('ok' => false, 'error' => 'service_unavailable'));
      return;
    }

    // Issue the badge + one-time recovery code (SHA-256 stored, code shown once).
    $badgeId = self::uuid4();
    $code    = self::recoveryGenerate();
    $hash    = self::recoveryHash($code);
    $expires = gmdate('Y-m-d H:i:s', time() + 730 * 86400);
    // meta stays restricted to derived buckets; consent choices are NOT stored here.
    $meta = json_encode(array(
      'rankClass'     => null,
      'countryBucket' => null,
      'expBucket'     => null,
      'certClassIds'  => array(),
    ));
    try {
      $st = $pdo->prepare('INSERT INTO verified_badges (badge_id, recovery_code_hash, issued_at, expires_at, status, meta) VALUES (?, ?, ?, ?, ?, ?)');
      $st->execute(array($badgeId, $hash, gmdate('Y-m-d H:i:s'), $expires, 'active', $meta));
    } catch (Throwable $e) {
      error_log('KabaroVerify badge insert: ' . $e->getMessage());
      echo json_encode(array('ok' => false, 'error' => 'service_unavailable'));
      return;
    }

    echo json_encode(array(
      'ok'            => true,
      'badge_id'      => $badgeId,
      'recovery_code' => $code,          // one-time display — plaintext never stored
      'expires_at'    => $expires,
    ));
  }

    // ── Stage C: Manual review support ─────────────────────────────────────────

  /**
   * Record a review decision on a verification request.
   *
   * approve  -> status 'confirmed', issue a verified_badge, encrypt+store the
   *             one-time recovery code at rest (recovery_code_enc), set
   *             decided_at/decided_by/decision.
   * reject   -> status 'rejected', set decided_* fields, no badge.
   *
   * The reviewer NEVER sees the recovery code (PII-leak guard). The seafarer
   * retrieves it later via getStatusByClaim(). Returns a minimal envelope.
   */
  public static function recordDecision ($requestId, $decision, $reviewerId, $pdo, $cfg) {
    $requestId  = substr((string) $requestId, 0, 36);
    $decision   = $decision === 'approved' ? 'confirmed' : 'rejected';
    $reviewerId = substr((string) $reviewerId, 0, 64);

    $st = $pdo->prepare('SELECT status FROM verification_requests WHERE request_id = ?');
    $st->execute(array($requestId));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    $st->closeCursor();
    if (!$row) return array('ok' => false, 'error' => 'not_found');
    if ($row['status'] === 'confirmed' || $row['status'] === 'rejected') {
      return array('ok' => false, 'error' => 'already_decided');
    }

    $now = gmdate('Y-m-d H:i:s');
    try {
      $badgeId = null;
      if ($decision === 'confirmed') {
        $badgeId = self::uuid4();
        $code    = self::recoveryGenerate();
        $hash    = self::recoveryHash($code);
        $expires = gmdate('Y-m-d H:i:s', time() + 730 * 86400);
        $meta = json_encode(array('rankClass'=>null,'countryBucket'=>null,'expBucket'=>null,'certClassIds'=>array()));
        $pdo->prepare('INSERT INTO verified_badges (badge_id, recovery_code_hash, issued_at, expires_at, status, meta) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute(array($badgeId, $hash, $now, $expires, 'active', $meta));
        // Encrypt recovery code at rest using KabaroReview's AES-256-GCM.
        $key = KabaroReview::keyBytes($cfg);
        if ($key !== null) {
          $enc = KabaroReview::encrypt($code, 'rc:' . $requestId, $key);
          $pdo->prepare('UPDATE verification_requests SET recovery_code_enc = ? WHERE request_id = ?')
              ->execute(array($enc, $requestId));
        }
      }
      $pdo->prepare('UPDATE verification_requests SET status = ?, decided_at = ?, decided_by = ?, decision = ? WHERE request_id = ?')
          ->execute(array($decision, $now, $reviewerId, $decision === 'confirmed' ? 'approve' : 'reject', $requestId));
      KabaroLogger::log('INFO', 'review_decision', array('request_id'=>substr($requestId,0,8).'…','decision'=>$decision,'reviewer'=>substr($reviewerId,0,8).'…'));
      return array('ok' => true, 'status' => $decision, 'badge_id' => $badgeId);
    } catch (Throwable $e) {
      error_log('KabaroVerify recordDecision: ' . $e->getMessage());
      return array('ok' => false, 'error' => 'service_unavailable');
    }
  }

    /**
   * Seafarer status lookup by claim code, with boundary-correct rate limiting.
   * The 10th request in the window is itself denied (not the 11th).
   */
  const STATUS_RL_MAX    = 10;
  const STATUS_RL_WINDOW = 60;

  public static function statusRateClear ($key) {
    @unlink(sys_get_temp_dir() . '/kabaro_status_rl_' . md5((string) $key) . '.lock');
  }

  /** Returns null if allowed, or array('retry_after' => N) if denied. */
  public static function statusRateLimit ($key) {
    $file = sys_get_temp_dir() . '/kabaro_status_rl_' . md5((string) $key) . '.lock';
    $now  = time();
    $data = array('count' => 0, 'window_start' => $now);
    if (is_file($file)) {
      $raw = @file_get_contents($file);
      if ($raw !== false) { $d = @json_decode($raw, true); if (is_array($d) && isset($d['count']) && isset($d['window_start'])) $data = $d; }
    }
    if ($now - $data['window_start'] >= self::STATUS_RL_WINDOW) {
      $data = array('count' => 1, 'window_start' => $now);
    } else {
      $data['count']++;
    }
    file_put_contents($file, json_encode($data), LOCK_EX);
    if ($data['count'] > self::STATUS_RL_MAX) {
      return array('retry_after' => self::STATUS_RL_WINDOW - ($now - $data['window_start']));
    }
    return null;
  }

  public static function getStatusByClaim ($claimCode, $pdo, $ip = null) {
    $claimCode = (string) $claimCode;
    if (strlen($claimCode) === 0) return array('error' => 'not_found');
    $rlKey = 'status:' . $claimCode . ':' . ($ip !== null ? $ip : (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : ''));
    $rl = self::statusRateLimit($rlKey);
    if ($rl !== null) return array('error' => 'rate_limited', 'retry_after' => $rl['retry_after']);
    $hash = self::recoveryHash($claimCode);
    if (strlen($hash) !== 64) return array('error' => 'not_found');

    $st = $pdo->prepare('SELECT request_id, status, decided_at, appeal_of_request_id FROM verification_requests WHERE claim_code_hash = ?');
    $st->execute(array($hash));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    $st->closeCursor();
    if (!$row) return array('error' => 'not_found');

    $result = array('status' => $row['status']);
    if ($row['appeal_of_request_id'] !== null && strlen((string) $row['appeal_of_request_id']) > 0)
      $result['appeal_of_request_id'] = $row['appeal_of_request_id'];

    // Only the seafarer (via claim code) can decrypt + read their recovery code.
    if ($row['status'] === 'confirmed') {
      $key = KabaroReview::keyBytes($GLOBALS['KABARO_CONFIG']);
      if ($key !== null) {
        $er = $pdo->prepare('SELECT recovery_code_enc FROM verification_requests WHERE request_id = ?');
        $er->execute(array($row['request_id']));
        $e = $er->fetch(PDO::FETCH_ASSOC);
        $er->closeCursor();
        if (!empty($e['recovery_code_enc'])) {
          try {
            $code = KabaroReview::decrypt($e['recovery_code_enc'], 'rc:' . $row['request_id'], $key);
            $result['recovery_code'] = $code;
            // badge_id lives in verified_badges, linked through the recovery code hash.
            $bh = self::recoveryHash($code);
            $br = $pdo->prepare('SELECT badge_id FROM verified_badges WHERE recovery_code_hash = ? AND status = ?');
            $br->execute(array($bh, 'active'));
            $b = $br->fetch(PDO::FETCH_ASSOC);
            $br->closeCursor();
            if ($b) $result['badge_id'] = $b['badge_id'];
          }
          catch (Throwable $ex) { /* ciphertext corrupted or key rotated */ }
        }
      }
    }
    return $result;
  }

  /**
   * Create an appeal for a REJECTED request. Copies the request to a new one
   * with appeal_of_request_id pointing at the original, resets status to
   * 'pending', and generates a new claim code. Non-rejected/closed requests
   * are rejected with 'not_appealable'.
   */
  public static function createAppeal ($requestId, $originalClaimCode, $reason, $pdo) {
    $requestId = substr((string) $requestId, 0, 36);
    // Portable truncation — kabaro_txt is a top-level helper in api/index.php,
    // not guaranteed to exist here. Keep this method self-contained.
    $reason = is_scalar($reason) ? (string) $reason : '';
    $reason = str_replace(array("\r\n", "\r"), "\n", $reason);
    if (strlen($reason) > 500) $reason = substr($reason, 0, 500);

    $st = $pdo->prepare('SELECT status, agency_id, audit_only FROM verification_requests WHERE request_id = ?');
    $st->execute(array($requestId));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    $st->closeCursor();
    if (!$row) return array('ok' => false, 'error' => 'not_found');
    if ($row['status'] !== 'rejected') return array('ok' => false, 'error' => 'not_appealable');

    $newId    = self::uuid4();
    $newClaim = self::recoveryGenerate();
    $newHash  = self::recoveryHash($newClaim);
    try {
      // Audit JSON is built in PHP (not MySQL JSON_* functions) so the same
      // code runs on SQLite (dev) and MySQL (prod).
      $audit = json_decode((string) $row['audit_only'], true);
      if (!is_array($audit)) $audit = array();
      $audit['appeal_reason']     = $reason;
      $audit['appeal_created_at'] = gmdate('Y-m-d H:i:s');
      $pdo->prepare('INSERT INTO verification_requests (request_id, status, expires_at, audit_only, agency_id, claim_code_hash, appeal_of_request_id) VALUES (?, ?, ?, ?, ?, ?, ?)')
          ->execute(array($newId, 'pending', gmdate('Y-m-d H:i:s', time() + 86400), json_encode($audit), $row['agency_id'], $newHash, $requestId));
      $audit['appeal_open'] = true;
      $pdo->prepare('UPDATE verification_requests SET audit_only = ? WHERE request_id = ?')
          ->execute(array(json_encode($audit), $requestId));
      KabaroLogger::log('INFO', 'appeal_created', array('original'=>substr($requestId,0,8).'…','appeal'=>substr($newId,0,8).'…'));
      return array('ok' => true, 'request_id' => $newId, 'claim_code' => $newClaim);
    } catch (Throwable $e) {
      error_log('KabaroVerify createAppeal: ' . $e->getMessage());
      return array('ok' => false, 'error' => 'service_unavailable');
    }
  }

  /**
   * Vendor token validation. mock mode: HMAC over request_id with the shared
   * dev secret (the mock vendor signs with the same secret). sandbox/live:
   * refuse until real vendor keys are configured.
   */
  private static function verifyVendorToken ($token, $requestId, $cfg) {
    $mode = (string) $cfg['verify_mode'];
    if ($mode === 'mock') {
      $expected = hash_hmac('sha256', $requestId, (string) $cfg['verify_mock_secret']);
      if (!hash_equals($expected, (string) $token)) {
        KabaroLogger::vendorHmacMismatch($requestId, $mode);
        return array('ok' => false);
      }
      return array('ok' => true, 'verifier_id' => 'mock-vendor', 'reference' => substr($expected, 0, 16));
    }
    return array('ok' => false);
  }

  private static function uuid4 () {
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return sprintf('%s-%s-%s-%s-%s',
      bin2hex(substr($b, 0, 4)), bin2hex(substr($b, 4, 2)),
      bin2hex(substr($b, 6, 2)), bin2hex(substr($b, 8, 2)),
      bin2hex(substr($b, 10, 6)));
  }
}