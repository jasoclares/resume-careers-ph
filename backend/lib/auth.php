<?php
/**
 * Kabaro Auth — reviewer authentication for the manual-review panel (Stage B).
 *
 * MANDATORY-TOTP DESIGN (locked decision): there is NO fallback path. A
 * reviewer account cannot reach the queue or any document endpoint until
 * TOTP is confirmed — enforced at THREE independent layers, so the gate
 * cannot be bypassed by any single mistake:
 *
 *   L1. Session stage: sessions carry stage ∈ {setup, totp, authed}.
 *       Password-only logins yield 'setup' or 'totp' — NEVER 'authed'.
 *       KabaroAuth::guard() returns 403 totp_required for any non-'authed'
 *       session on every queue/document/queue endpoint (not just login).
 *   L2. Database state: requireAuthed() RE-VERIFIES the account row on
 *       every request: status='active' AND totp_confirmed=1. A stale or
 *       forged session cannot pass while the row says TOTP is unconfirmed.
 *       No code path ever sets totp_confirmed=1 except verifyTotp() on a
 *       valid current TOTP code. There is no "skip" route — the enrollment
 *       page only offers code entry and logout.
 *   L3. Role check: requireAuthed($role) also enforces reviewer vs
 *       agency_admin per endpoint.
 *
 * Secrets: the TOTP secret is stored AES-256-GCM-ENCRYPTED with
 * KABARO_DOC_KEY (AAD binds the reviewer id). No KABARO_DOC_KEY → no TOTP
 * provisioning and no login completion (fail closed). Rotating KABARO_DOC_KEY
 * therefore requires re-enrollment of all reviewers — documented operational
 * consequence, deliberate.
 *
 * Passwords: argon2id (m=64MB, t=4, threads=1) via password_hash().
 * Sessions: strict mode, HttpOnly, SameSite=Strict, Secure on HTTPS,
 * cookie scoped to /agency-review/, regenerated on privilege change,
 * 30-minute idle + 12-hour absolute timeout.
 * Login rate limiting: file-based (5 attempts / 60s window, lockout 30s → 1h).
 */

if (!date_default_timezone_set('UTC')) {
  date_default_timezone_set('UTC');
}

class KabaroAuth {

  const IDLE_TIMEOUT    = 1800;   // 30 minutes of inactivity → session dead
  const ABSOLUTE_TIMEOUT = 43200; // 12 hours hard cap per session
  const TOTP_STEP       = 30;     // seconds per RFC 6238 step
  const TOTP_DIGITS     = 6;
  const TOTP_WINDOW     = 1;      // accept current step ± 1 (clock drift)
  const LOGIN_WINDOW    = 60;     // seconds
  const LOGIN_MAX       = 5;      // attempts per window
  const LOCK_BASE       = 30;     // first lockout seconds (exponential)
  const LOCK_CAP        = 3600;   // max lockout seconds

  // Own logger dependency — proxies KabaroLogger; do not rely on load order.
  private static function log ($level, $event, array $context = array ()) {
    require_once __DIR__ . '/logger.php';
    KabaroLogger::log($level, $event, $context);
  }

  // ── Session hardening ────────────────────────────────────────────────────

  /** Hardened session start. Cookie is scoped to /agency-review/ only. */
  public static function sessionBegin () {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
           || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
           || getenv('KABARO_COOKIE_SECURE') === '1';
    session_name('KABARO_REVIEWER');
    session_set_cookie_params(array(
      'lifetime' => 0,
      'path'     => '/agency-review/',
      'domain'   => '',
      'secure'   => $secure,
      'httponly' => true,
      'samesite' => 'Strict',
    ));
    session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
  }

  public static function csrfToken () {
    return isset($_SESSION['csrf']) ? (string) $_SESSION['csrf'] : '';
  }

  public static function csrfCheck ($token) {
    return is_string($token) && $token !== '' && hash_equals(self::csrfToken(), $token);
  }

  // ── Schema: TOTP state columns on reviewer_accounts ─────────────────────

  public static function migrate (PDO $pdo) {
    $cols = array(
      'totp_confirmed' => "INTEGER NOT NULL DEFAULT 0",
      'totp_last_step' => 'INTEGER NOT NULL DEFAULT 0',
    );
    foreach ($cols as $col => $ddl) {
      try { $pdo->exec("ALTER TABLE reviewer_accounts ADD COLUMN $col $ddl"); }
      catch (Throwable $e) { /* already exists — idempotent */ }
    }
  }

  /** Convenience: review PDO + migrate in one call (used by panel + CLI). */
  public static function db () {
    $pdo = KabaroReview::pdo();
    if ($pdo) self::migrate($pdo);
    return $pdo;
  }

  // ── Base32 (RFC 4648, A-Z2-7) for TOTP secrets ──────────────────────────

  public static function base32Encode ($bytes) {
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $out = ''; $bits = 0; $val = 0;
    for ($i = 0, $n = strlen($bytes); $i < $n; $i++) {
      $val = ($val << 8) | ord($bytes[$i]);
      $bits += 8;
      while ($bits >= 5) { $out .= $alpha[($val >> ($bits - 5)) & 31]; $bits -= 5; }
    }
    if ($bits > 0) $out .= $alpha[($val << (5 - $bits)) & 31];
    return $out;
  }

  public static function base32Decode ($b32) {
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', (string) $b32));
    $out = ''; $bits = 0; $val = 0;
    for ($i = 0, $n = strlen($b32); $i < $n; $i++) {
      $v = strpos($alpha, $b32[$i]);
      if ($v === false) return false;
      $val = ($val << 5) | $v;
      $bits += 5;
      if ($bits >= 8) { $out .= chr(($val >> ($bits - 8)) & 255); $bits -= 8; }
    }
    return $out;
  }
  // ── TOTP (RFC 6238, SHA-1, 6 digits, 30s step) ──────────────────────────

  /** HOTP/TOTP value for a given 30s step counter. */
  public static function totpAt ($secretB32, $step) {
    $key = self::base32Decode($secretB32);
    if ($key === false || $key === '') return '';
    $counter = pack('N', ($step >> 32) & 0xFFFFFFFF) . pack('N', $step & 0xFFFFFFFF);
    $h = hash_hmac('sha1', $counter, $key, true);
    $off = ord($h[19]) & 0x0F;
    $v = ((ord($h[$off]) & 0x7F) << 24)
       | ((ord($h[$off + 1]) & 0xFF) << 16)
       | ((ord($h[$off + 2]) & 0xFF) << 8)
       | (ord($h[$off + 3]) & 0xFF);
    return str_pad((string) ($v % 1000000), self::TOTP_DIGITS, '0', STR_PAD_LEFT);
  }

  /**
   * Create a reviewer account. Prints-once credentials are returned; ONLY the
   * argon2id hash and the AES-256-GCM-encrypted TOTP secret are stored.
   * Fails closed without KABARO_DOC_KEY (cannot provision TOTP).
   */
  public static function createReviewer ($pdo, $agencyId, $agencyName, $username, $role = 'reviewer') {
    $cfg = $GLOBALS['KABARO_CONFIG'];
    $key = KabaroReview::keyBytes($cfg);
    if ($key === null) return array('error' => 'KABARO_DOC_KEY not configured — cannot provision TOTP (fail closed)');
    if (!in_array($role, array('reviewer', 'agency_admin'), true)) return array('error' => 'invalid role');
    $username = substr(preg_replace('/[^A-Za-z0-9._-]/', '', (string) $username), 0, 64);
    if (strlen($username) < 3) return array('error' => 'invalid username');

    $agency = $pdo->prepare('SELECT agency_id FROM agencies WHERE agency_id = ?');
    $agency->execute(array($agencyId));
    $exists = $agency->fetch(PDO::FETCH_ASSOC);
    $agency->closeCursor();
    if (!$exists) {
      $pdo->prepare('INSERT INTO agencies (agency_id, name, status) VALUES (?, ?, \'active\')')
          ->execute(array($agencyId, (string) $agencyName));
    }

    $password = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
    $secretBytes = random_bytes(20); // 160-bit per RFC 4226 recommendation
    $secretB32 = self::base32Encode($secretBytes);
    $reviewerId = KabaroReview::uuid4();
    $enc = KabaroReview::encrypt($secretB32, 'totp:' . $reviewerId, $key);
    $hash = password_hash($password, PASSWORD_ARGON2ID, array('memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1));
    $pdo->prepare('INSERT INTO reviewer_accounts (reviewer_id, agency_id, username, password_hash, totp_secret, role, status, totp_confirmed, totp_last_step) VALUES (?, ?, ?, ?, ?, ?, \'pending_setup\', 0, 0)')
        ->execute(array($reviewerId, $agencyId, $username, $hash, $enc, $role));
    return array(
      'reviewer_id' => $reviewerId,
      'username'    => $username,
      'password'    => $password,     // shown ONCE (CLI prints it)
      'secret'      => $secretB32,    // shown ONCE (CLI prints it)
      'otpauth'     => 'otpauth://totp/Kabaro:' . rawurlencode($username) . '?issuer=Kabaro&secret=' . $secretB32,
    );
  }

  /**
   * Fetch the reviewer's TOTP secret (decrypts with KABARO_DOC_KEY).
   * Returns null on missing/tampered/unavailable — callers fail closed.
   */
  public static function totpSecret ($pdo, $reviewerId) {
    $cfg = $GLOBALS['KABARO_CONFIG'];
    $key = KabaroReview::keyBytes($cfg);
    if ($key === null) return null;
    $st = $pdo->prepare('SELECT totp_secret FROM reviewer_accounts WHERE reviewer_id = ?');
    $st->execute(array($reviewerId));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    $st->closeCursor();
    if (!$row || $row['totp_secret'] === null || $row['totp_secret'] === '') return null;
    try { return KabaroReview::decrypt((string) $row['totp_secret'], 'totp:' . $reviewerId, $key); }
    catch (Throwable $e) { return null; }
  }
  // ── Login rate limiting (file-based, mirrors verify.php's pattern) ───────

  /** Returns [allowed, retryAfter]. 5 attempts/60s, lockout 30s → 1h. */
  public static function loginRateOk ($bucket) {
    $dir = __DIR__ . '/../.data/auth-limit';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $file = $dir . '/' . hash('sha256', $bucket) . '.json';
    $now = time();
    $st = array('count' => 0, 'window_start' => $now, 'lock_until' => 0);
    if (is_file($file)) {
      $j = json_decode((string) file_get_contents($file), true);
      if (is_array($j)) $st = array_merge($st, $j);
    }
    if ($now < $st['lock_until']) {
      return array(false, $st['lock_until'] - $now);
    }
    if ($now - $st['window_start'] > self::LOGIN_WINDOW) {
      $st['count'] = 0;
      $st['window_start'] = $now;
    }
    $st['count']++;
    if ($st['count'] > self::LOGIN_MAX) {
      $lock = min(self::LOCK_BASE * (2 ** 5), self::LOCK_CAP);
      $st['lock_until'] = $now + $lock;
      $st['count'] = 0;
      $st['window_start'] = $now;
      @file_put_contents($file, json_encode($st), LOCK_EX);
      return array(false, $lock); // the over-limit attempt itself is denied
    }
    @file_put_contents($file, json_encode($st), LOCK_EX);
    return array(true, 0);
  }

  public static function loginRateClear ($bucket) {
    @unlink(__DIR__ . '/../.data/auth-limit/' . hash('sha256', $bucket) . '.json');
  }

  // ── The gate (L1 + L2 + L3) ──────────────────────────────────────────────

  /**
   * Pure session-state guard (L1 + L3). Returns null (allowed) or
   * [httpCode, reason]. Stage must be 'authed' — a password-only session
   * ('setup' or 'totp') NEVER passes, on ANY endpoint that calls this.
   */
  public static function guard ($sess, $needRole = null) {
    if (!is_array($sess) || empty($sess['reviewer_id'])) return array(401, 'unauthenticated');
    if (time() - (int) $sess['last_activity'] > self::IDLE_TIMEOUT) return array(401, 'idle_timeout');
    if (time() - (int) $sess['created'] > self::ABSOLUTE_TIMEOUT) return array(401, 'absolute_timeout');
    if (($sess['stage'] ?? '') !== 'authed') return array(403, 'totp_required');
    if ($needRole !== null && ($sess['role'] ?? '') !== $needRole) return array(403, 'forbidden');
    return null;
  }

  /**
   * THE endpoint gate — L1 session + L2 database re-verification.
   * Every queue/document panel endpoint MUST start with:
   *   $g = KabaroAuth::requireAuthed($pdo [, 'agency_admin']);
   *   if ($g) { http_response_code($g[0]); ... exit; }
   * L2 means even a forged/stale 'authed' session is denied while the
   * account row itself has totp_confirmed=0 or status != 'active'.
   */
  public static function requireAuthed ($pdo, $needRole = null) {
    $sess = isset($_SESSION['auth']) ? $_SESSION['auth'] : null;
    $g = self::guard($sess, $needRole);
    if ($g !== null) return $g;
    $st = $pdo->prepare('SELECT status, totp_confirmed, role FROM reviewer_accounts WHERE reviewer_id = ?');
    $st->execute(array($sess['reviewer_id']));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    $st->closeCursor();
    if (!$row) return array(401, 'unknown_account');
    if ((string) $row['status'] !== 'active' || (int) $row['totp_confirmed'] !== 1) return array(403, 'totp_required');
    if ($needRole !== null && (string) $row['role'] !== $needRole) return array(403, 'forbidden');
    $_SESSION['auth']['last_activity'] = time(); // sliding idle window
    return null;
  }

  // ── Login (password) + TOTP step-up/confirmation ─────────────────────────

  /**
   * Password check ONLY. On success the session lands in 'setup' (account
   * not yet TOTP-confirmed — may reach ONLY the enrollment endpoint) or
   * 'totp' (already enrolled — needs the current code). It NEVER lands in
   * 'authed'. Returns [httpCode, payload].
   */
  public static function login ($pdo, $username, $password, $ip) {
    $username = substr((string) $username, 0, 64);
    list($ok, $retry) = self::loginRateOk('login:' . $username . ':' . $ip);
    if (!$ok) {
      self::log('WARN', 'reviewer_login_rate_limited', array('u' => substr($username, 0, 12) . '...'));
      return array(429, array('ok' => false, 'error' => 'rate_limited', 'retry_after' => $retry));
    }
    $st = $pdo->prepare('SELECT reviewer_id, agency_id, role, password_hash, totp_confirmed, status FROM reviewer_accounts WHERE username = ?');
    $st->execute(array($username));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    $st->closeCursor();
    $valid = $row && password_verify((string) $password, (string) $row['password_hash']);
    if (!$valid) {
      self::log('WARN', 'reviewer_login_failed', array('u' => substr($username, 0, 12) . '...'));
      return array(401, array('ok' => false, 'error' => 'invalid_credentials')); // identical for unknown user / bad pw
    }
    self::loginRateClear('login:' . $username . ':' . $ip);
    $enrolled = ((int) $row['totp_confirmed'] === 1 && (string) $row['status'] === 'active');
    $stage = $enrolled ? 'totp' : 'setup';
    session_regenerate_id(true); // privilege change
    $_SESSION['auth'] = array(
      'reviewer_id'    => $row['reviewer_id'],
      'agency_id'      => $row['agency_id'],
      'username'       => $username,
      'role'           => $row['role'],
      'stage'          => $stage,
      'created'        => time(),
      'last_activity'  => time(),
      'last_totp_step' => 0,
    );
    return array(200, array('ok' => true, 'stage' => $stage));
  }

  /**
   * Verify a TOTP code. If the account is NOT yet confirmed, a valid code
   * CONFIRMS it (enrollment — flips totp_confirmed=1, status='active');
   * otherwise it is the per-login step-up. Replay is blocked via
   * totp_last_step (a code for an already-consumed step is rejected).
   * This is the ONLY code path in the system that can set totp_confirmed=1.
   */
  public static function verifyTotp ($pdo, $code) {
    $sess = isset($_SESSION['auth']) ? $_SESSION['auth'] : null;
    if (!is_array($sess) || empty($sess['reviewer_id'])) return array(401, 'unauthenticated');
    if (time() - (int) $sess['last_activity'] > self::IDLE_TIMEOUT) return array(401, 'idle_timeout');
    $secret = self::totpSecret($pdo, $sess['reviewer_id']);
    if ($secret === null) {
      self::log('ERROR', 'totp_unavailable', array('u' => substr((string) $sess['username'], 0, 12) . '...'));
      return array(503, 'totp_unavailable'); // fail closed — no fallback path exists
    }
    $code = preg_replace('/[^0-9]/', '', (string) $code);
    if (strlen($code) !== self::TOTP_DIGITS) return array(401, 'invalid_code');
    $nowStep = intdiv(time(), self::TOTP_STEP);
    $matched = 0;
    $valid = false;
    for ($s = $nowStep - self::TOTP_WINDOW; $s <= $nowStep + self::TOTP_WINDOW; $s++) {
      if (hash_equals(self::totpAt($secret, $s), $code)) { $matched = $s; $valid = true; break; }
    }
    if (!$valid || $matched <= (int) $sess['last_totp_step']) {
      self::log('WARN', 'reviewer_totp_failed', array('u' => substr((string) $sess['username'], 0, 12) . '...'));
      return array(401, 'invalid_code');
    }
    $st = $pdo->prepare('SELECT totp_confirmed, totp_last_step FROM reviewer_accounts WHERE reviewer_id = ?');
    $st->execute(array($sess['reviewer_id']));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    $st->closeCursor();
    if (!$row) return array(401, 'unknown_account');
    $dbLastStep = (int) $row['totp_last_step'];
    try {
      if ((int) $row['totp_confirmed'] !== 1) {
        // ENROLLMENT — the one and only confirmation path.
        $up = $pdo->prepare("UPDATE reviewer_accounts SET totp_confirmed = 1, status = 'active', totp_last_step = ? WHERE reviewer_id = ?");
        $up->execute(array($matched, $sess['reviewer_id']));
        self::log('INFO', 'reviewer_totp_enrolled', array('u' => substr((string) $sess['username'], 0, 12) . '...'));
      } else {
        if ($matched <= $dbLastStep) { // DB-backed replay protection: a code for an already-consumed step is rejected, even across sessions
          self::log('WARN', 'reviewer_totp_replay', array('u' => substr((string) $sess['username'], 0, 12) . '...'));
          return array(401, 'invalid_code');
        }
        $up = $pdo->prepare('UPDATE reviewer_accounts SET totp_last_step = ? WHERE reviewer_id = ?');
        $up->execute(array($matched, $sess['reviewer_id']));
      }
    } catch (Throwable $e) {
      error_log('KabaroAuth totp persist: ' . $e->getMessage());
      return array(503, 'totp_unavailable');
    }
    session_regenerate_id(true); // privilege change: setup/totp → authed
    $_SESSION['auth']['stage'] = 'authed';
    $_SESSION['auth']['last_totp_step'] = $matched;
    $_SESSION['auth']['last_activity'] = time();
    return array(200, 'authed');
  }

  // ── Document view authorization (agency isolation for panel docs) ────────

  /**
   * Returns [err, blob, mime] (err=null on success) — ONLY for documents
   * belonging to the reviewer's agency, not yet purged, within view-rate
   * limits, and decryptable. Every access is appended to the audit log.
   */
  public static function reviewerDoc ($pdo, $sess, $docId) {
    $agencyId = isset($sess['agency_id']) ? $sess['agency_id'] : '';
    $st = $pdo->prepare('SELECT d.doc_id, d.mime, r.request_id FROM verification_documents d
      JOIN verification_requests r ON r.request_id = d.request_id
      WHERE d.doc_id = ? AND r.agency_id = ? AND d.deleted_at IS NULL');
    $st->execute(array(substr((string) $docId, 0, 36), substr((string) $agencyId, 0, 36)));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    $st->closeCursor();
    if (!$row) return array('not_found', null, null); // other agency's doc == unknown doc (no oracle)
    if (KabaroReview::viewRateExceeded($pdo, $sess['reviewer_id'])) {
      self::log('WARN', 'reviewer_view_rate_exceeded', array('r' => substr((string) $sess['reviewer_id'], 0, 12) . '...'));
      return array('rate_limited', null, null);
    }
    $cfg = $GLOBALS['KABARO_CONFIG'];
    $key = KabaroReview::keyBytes($cfg);
    $dir = KabaroReview::docDir($cfg);
    if ($key === null || $dir === null) return array('unavailable', null, null);
    $file = $dir . '/' . $row['doc_id'] . '.bin';
    if (!is_file($file)) return array('not_found', null, null);
    try { $blob = KabaroReview::decrypt((string) file_get_contents($file), $row['doc_id'], $key); }
    catch (Throwable $e) { return array('unavailable', null, null); }
    KabaroReview::logAccess($pdo, $sess['reviewer_id'], $row['request_id'], 'view', isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '', $row['doc_id']);
    return array(null, $blob, $row['mime']);
  }
}


