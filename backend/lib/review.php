<?php
/**
 * Kabaro Review — manual partner-agency verification (Stage A).
 *
 * ARCHITECTURE CHANGE (approved): the automated third-party vendor is replaced
 * by human reviewers at partner agencies. Documents now transit and rest on
 * OUR servers, encrypted, for a bounded review window. This replaces the old
 * structural guarantee ("no column capable of holding document bytes") with
 * four explicit, testable guarantees:
 *
 *   G1. Documents are AES-256-GCM encrypted at rest; the key is never stored
 *       next to the data (env KABARO_DOC_KEY). Without it, nothing writes and
 *       nothing decrypts — fail closed.
 *   G2. Documents live OUTSIDE the web root and are only ever reachable via
 *       authenticated reviewer endpoints (Stage B). No direct file URLs.
 *   G3. Every document access is appended to document_access_log with actor,
 *       action, timestamp, IP — the dispute audit trail (12-month retention).
 *   G4. Documents are auto-purged: <=72h after the decision, or 30 days after
 *       an abandoned request. Purge is server-side, never staff-dependent.
 *
 * PII rules unchanged: verified_badges meta stays buckets-only, analytics
 * stays the five CHECK-constrained values (agency_id is structurally absent
 * from analytics_events — enforced by schema, proven by test), and the
 * seafarer remains accountless via a hashed claim code (same Crockford
 * generator + SHA-256-only storage as the recovery code).
 *
 * DB: MySQL in production; SQLite ONLY when KABARO_DEV_DB=sqlite and no
 * MySQL is configured (same gate as KabaroDb / KabaroVerify).
 */

if (!date_default_timezone_set('UTC')) {
  date_default_timezone_set('UTC');
}

class KabaroReview {

  // ── LOCKED policy constants (deliberate decisions — NOT placeholders) ─────
  const DOC_RETENTION_HOURS = 72;    // document auto-deleted <= 72h after decision
  const AUDIT_LOG_MONTHS    = 12;    // document_access_log retained 12 months
  const VIEW_RATE_LIMIT     = 40;    // reviewer document views per hour before flag
  const VIEW_RATE_WINDOW    = 3600;  // seconds in the view-rate window
  const MAX_DOC_MB          = 10;    // upload size cap
  const REQUEST_TTL_DAYS    = 30;    // matches KabaroVerify SESSION_TTL_DAYS
  const REVIEW_TURNAROUND   = '3-5 business days'; // locked consent-copy promise

  /** MIME → canonical extension. Anything else is rejected before storage. */
  const ALLOWED_MIME = array(
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
  );

  // ── DB (same dual-driver pattern as KabaroVerify) ────────────────────────

  /** Returns a PDO connection (MySQL prod / SQLite dev fallback), or null. */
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
        $pdo = new PDO('sqlite:' . $dir . '/kabaro-dev.sqlite', null, null, $opts);
        // Dev-only store is shared by three PDO connections (Db/Verify/Review);
        // busy_timeout prevents spurious 'database is locked' under contention.
        $pdo->exec('PRAGMA busy_timeout=5000');
      } else {
        $dsn = 'mysql:host=' . $cfg['db_host'] . ';port=' . (int) $cfg['db_port']
             . ';dbname=' . $cfg['db_name'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, (string) $cfg['db_user'], (string) $cfg['db_password'], $opts);
      }
      self::ensureSchema($pdo);
      self::migrateRequests($pdo);
      return $pdo;
    } catch (Throwable $e) {
      error_log('KabaroReview: ' . $e->getMessage());
      return null;
    }
  }

  /** Portable DDL (MySQL + SQLite) for the manual-review tables. No doc bytes. */
  private static function ensureSchema (PDO $pdo) {
    $sqlite = (strpos($pdo->getAttribute(PDO::ATTR_DRIVER_NAME), 'sqlite') !== false);
    $intPrimary = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $timestampDefault = $sqlite ? "TEXT NOT NULL DEFAULT (datetime('now'))" : 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP';
    $timestampNullable = $sqlite ? 'TEXT DEFAULT NULL' : 'TIMESTAMP NULL DEFAULT NULL';

    $stmts = array(
      // verification_requests: normally created by KabaroVerify (which is
      // always loaded alongside), but review MUST NOT assume connection
      // order — CREATE IF NOT EXISTS is idempotent with verify.php's DDL.
      "CREATE TABLE IF NOT EXISTS verification_requests (
        request_id  VARCHAR(36) NOT NULL,
        status      VARCHAR(20) NOT NULL DEFAULT 'pending',
        expires_at  TIMESTAMP   NOT NULL,
        audit_only  TEXT        NOT NULL,
        created_at  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (request_id)
      )",
      "CREATE INDEX IF NOT EXISTS idx_vr_status ON verification_requests (status)",
      "CREATE INDEX IF NOT EXISTS idx_vr_expires ON verification_requests (expires_at)",
      // Partner agencies (verification reviewers — NOT the Stage 4 shipping
      // partners in partner_keys; different entity, different table).
      "CREATE TABLE IF NOT EXISTS agencies (
        agency_id   VARCHAR(36)  NOT NULL,
        name        VARCHAR(255) NOT NULL,
        status      VARCHAR(20)  NOT NULL DEFAULT 'active',
        created_at  $timestampDefault,
        PRIMARY KEY (agency_id)
      )",
      // Reviewer accounts (Stage B wires auth). totp_secret is stored
      // ENCRYPTED with KABARO_DOC_KEY — never plaintext in the DB.
      "CREATE TABLE IF NOT EXISTS reviewer_accounts (
        reviewer_id    VARCHAR(36)  NOT NULL,
        agency_id      VARCHAR(36)  NOT NULL,
        username       VARCHAR(64)  NOT NULL,
        password_hash  VARCHAR(255) NOT NULL,
        totp_secret    TEXT         DEFAULT NULL,
        role           VARCHAR(20)  NOT NULL DEFAULT 'reviewer',
        status         VARCHAR(20)  NOT NULL DEFAULT 'pending_setup',
        created_at     $timestampDefault,
        last_login_at  $timestampNullable,
        PRIMARY KEY (reviewer_id),
        UNIQUE (username)
      )",
      // Encrypted document index — bytes NEVER live here, only in the
      // encrypted doc dir (G1/G2). sha256 is integrity metadata of the
      // ORIGINAL upload for tamper detection; never released.
      "CREATE TABLE IF NOT EXISTS verification_documents (
        doc_id      VARCHAR(36)  NOT NULL,
        request_id  VARCHAR(36)  NOT NULL,
        mime        VARCHAR(50)  NOT NULL,
        size_bytes  INTEGER      NOT NULL,
        sha256      CHAR(64)     NOT NULL,
        -- scan_status records the malware posture per file: clean | skipped
        -- | infected | scan_failed. 'skipped' is the honest residual-risk
        -- marker when no ClamAV binary is configured on the host.
        scan_status VARCHAR(20)  NOT NULL DEFAULT 'skipped',
        created_at  $timestampDefault,
        deleted_at  $timestampNullable,
        PRIMARY KEY (doc_id)
      )",
      // Append-only dispute audit trail (G3; AUDIT_LOG_MONTHS retention).
      "CREATE TABLE IF NOT EXISTS document_access_log (
        log_id       $intPrimary,
        reviewer_id  VARCHAR(36)  NOT NULL,
        request_id   VARCHAR(36)  NOT NULL,
        doc_id       VARCHAR(36)  DEFAULT NULL,
        action       VARCHAR(20)  NOT NULL,
        reviewer_ip  VARCHAR(45)  NOT NULL DEFAULT '',
        user_agent   VARCHAR(255) NOT NULL DEFAULT '',
        created_at   $timestampDefault
      )",
      "CREATE INDEX IF NOT EXISTS idx_vd_request ON verification_documents (request_id)",
      "CREATE INDEX IF NOT EXISTS idx_vd_deleted ON verification_documents (deleted_at)",
      "CREATE INDEX IF NOT EXISTS idx_dal_reviewer ON document_access_log (reviewer_id, created_at)",
      "CREATE INDEX IF NOT EXISTS idx_dal_request ON document_access_log (request_id)",
    );
    foreach ($stmts as $s) {
      try { $pdo->exec($s); } catch (Throwable $e) { error_log('KabaroReview schema: ' . $e->getMessage()); }
    }
  }

  /**
   * Column migrations on the EXISTING verification_requests table (created by
   * KabaroVerify). Duplicate-column errors are swallowed so the migration is
   * idempotent on both MySQL and SQLite.
   */
  private static function migrateRequests (PDO $pdo) {
    $cols = array(
      'agency_id'            => 'VARCHAR(36) DEFAULT NULL',
      'claim_code_hash'      => 'CHAR(64) DEFAULT NULL',
      'decided_at'           => 'TIMESTAMP NULL DEFAULT NULL',
      'decided_by'           => 'VARCHAR(36) DEFAULT NULL',
      'decision'             => 'VARCHAR(20) DEFAULT NULL',
            'appeal_of_request_id' => 'VARCHAR(36) DEFAULT NULL',
      'recovery_code_enc'    => 'TEXT DEFAULT NULL',
    );
    foreach ($cols as $col => $ddl) {
      try { $pdo->exec("ALTER TABLE verification_requests ADD COLUMN $col $ddl"); }
      catch (Throwable $e) { /* already exists — expected on re-run */ }
    }
    try { $pdo->exec('CREATE UNIQUE INDEX uq_vr_claim ON verification_requests (claim_code_hash)'); }
    catch (Throwable $e) { /* already exists — expected on re-run */ }
  }
  // ── Crypto (G1) — AES-256-GCM via openssl (present on cPanel + dev) ─────
  // Wire format: [12-byte IV][16-byte auth tag][ciphertext]. The request-scoped
  // doc_id is bound as AAD so blobs cannot be swapped between documents.

  /** 32-byte key from env, or null when unset (fail closed everywhere). */
  public static function keyBytes ($cfg) {
    $raw = base64_decode((string) ($cfg['doc_key'] ?? ''), true);
    return (is_string($raw) && strlen($raw) === 32) ? $raw : null;
  }

  /** Encrypt bytes; binds $docId as AAD. Throws when key missing. */
  public static function encrypt ($plaintext, $docId, $key) {
    $iv  = random_bytes(12);
    $tag = '';
    $ct  = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $docId);
    if ($ct === false) throw new RuntimeException('encrypt failed');
    return $iv . $tag . $ct;
  }

  /** Decrypt [IV][TAG][CT] with AAD; throws on tamper or wrong key. */
  public static function decrypt ($blob, $docId, $key) {
    if (strlen($blob) < 29) throw new RuntimeException('blob too short');
    $iv = substr($blob, 0, 12);
    $tag = substr($blob, 12, 16);
    $ct  = substr($blob, 28);
    $pt  = openssl_decrypt($ct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $docId);
    if ($pt === false) throw new RuntimeException('decrypt failed (tamper or wrong key)');
    return $pt;
  }

  /** Storage dir resolution: env override > dev .data/docs > null (fail closed). */
  public static function docDir ($cfg) {
    $dir = trim((string) ($cfg['doc_dir'] ?? ''));
    if ($dir !== '') return $dir;
    if (getenv('KABARO_DEV_DB') === 'sqlite') return __DIR__ . '/../.data/docs';
    return null; // production without explicit KABARO_DOC_DIR → refuse
  }

  /** Refuse web-root/PHP-file locations — documents must never be web-served. */
  private static function docDirSafe ($dir) {
    $real = realpath($dir) ?: $dir;
    // Empty-string DOCUMENT_ROOT (CLI) must NOT count as a web root —
    // realpath('') resolves to the CWD and would falsely flag everything.
    $docRoot = (isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== '')
      ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    if ($docRoot && strpos($real, $docRoot) === 0) return false;      // inside web root
    if (preg_match('/\.(php|phtml|phar)$/i', $dir)) return false;     // looks like code
    return true;
  }

  // ── Malware scan hook (config-conditional; honest residual-risk marker) ──
  // KABARO_CLAMAV_PATH empty → 'skipped' (recorded per-file; documented risk).
  // clamscan exit codes: 0 = clean, 1 = infected, other = scanner failure →
  // fail closed ('scan_failed') rather than store an unscannable file.
  public static function clamScan ($tmpPath, $cfg) {
    $bin = trim((string) ($cfg['clamav_path'] ?? ''));
    if ($bin === '') return 'skipped';
    if (!is_file($bin)) { KabaroLogger::log('WARN', 'clamav_binary_missing', array('configured' => 1)); return 'skipped'; }
    $cmd = '"' . $bin . '" --no-summary --stdout ' . escapeshellarg($tmpPath) . ' 2>&1';
    exec($cmd, $out, $code);
    if ($code === 0) return 'clean';
    if ($code === 1) { KabaroLogger::log('WARN', 'doc_scan_infected', array('scan' => 'clamav')); return 'infected'; }
    KabaroLogger::log('ERROR', 'doc_scan_failed', array('exit' => $code));
    return 'scan_failed';
  }
  // ── Upload (multipart) — the ONLY Stage A write path for documents ───────
  // CSRF posture: there is no session cookie to ride; the request_id (UUID,
  // known only to the browser that called /api/verify/session) is the
  // capability token, same assumption as the vendor flow. Cross-origin
  // simple-POSTs are additionally rejected via Origin checking (below).

  /** Origin allowlist check for multipart POSTs (no CORS preflight fires). */
  public static function originAllowed ($cfg) {
    $origin = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
    if ($origin === '') return true; // same-origin fetches may omit Origin
    $allow = (string) ($cfg['allow_origin'] ?? '*');
    if ($allow === '*') return true;
    foreach (explode(',', $allow) as $o) {
      if (rtrim(trim($o), '/') === rtrim($origin, '/')) return true;
    }
    return false;
  }

  /**
   * Handle a seafarer document upload for an existing pending session.
   * $file: $_FILES['document']-style array. $body: $_POST (request_id, agency_id).
   * Returns [httpCode, payload]. Fail-closed on missing key/dir. The plaintext
   * upload never touches disk outside PHP's private tmp; the stored file is
   * ciphertext only, named by doc_id, 0600, in a non-web-served directory.
   */
  public static function handleUpload ($file, $body, $cfg, $ip) {
    $key = self::keyBytes($cfg);
    $dir = self::docDir($cfg);
    if ($key === null || $dir === null || !self::docDirSafe($dir)) {
      KabaroLogger::log('ERROR', 'doc_service_misconfigured', array(
        'key_set' => $key !== null ? 1 : 0,
        'dir_set' => $dir !== null ? 1 : 0,
      ));
      return array(503, array('ok' => false, 'error' => 'service_unavailable'));
    }
    if (!is_array($file) || (isset($file['error']) ? $file['error'] : UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
      return array(400, array('ok' => false, 'error' => 'invalid_request'));
    }
    $max = self::MAX_DOC_MB * 1024 * 1024;
    if (!isset($file['size']) || (int) $file['size'] <= 0 || (int) $file['size'] > $max) {
      return array(413, array('ok' => false, 'error' => 'payload_too_large'));
    }
    $pdo = self::pdo();
    if (!$pdo) return array(503, array('ok' => false, 'error' => 'service_unavailable'));

    $requestId = substr(preg_replace('/[^A-Za-z0-9-]/', '', (string) ($body['request_id'] ?? '')), 0, 36);
    $agencyId  = substr(preg_replace('/[^A-Za-z0-9-]/', '', (string) ($body['agency_id'] ?? '')), 0, 36);
    if ($requestId === '' || $agencyId === '') {
      return array(400, array('ok' => false, 'error' => 'invalid_request'));
    }

    // The agency must exist and be active, and the session must be pending
    // and unexpired. Identical envelope for every failure reason (no oracle).
    try {
      $st = $pdo->prepare('SELECT status, expires_at FROM verification_requests WHERE request_id = ?');
      $st->execute(array($requestId));
      $req = $st->fetch(PDO::FETCH_ASSOC);
      $st->closeCursor();
      $ag = $pdo->prepare('SELECT agency_id FROM agencies WHERE agency_id = ? AND status = \'active\'');
      $ag->execute(array($agencyId));
      $agency = $ag->fetch(PDO::FETCH_ASSOC);
      $ag->closeCursor();
    } catch (Throwable $e) {
      error_log('KabaroReview upload: ' . $e->getMessage());
      return array(503, array('ok' => false, 'error' => 'service_unavailable'));
    }
    if (!$req || !$agency || $req['status'] !== 'pending' || (string) $req['expires_at'] <= gmdate('Y-m-d H:i:s')) {
      return array(400, array('ok' => false, 'error' => 'invalid_request'));
    }
    // MIME via fileinfo on the real bytes — never trust the client filename.
    $mime = '';
    if (function_exists('finfo_file')) {
      $fi = finfo_open(FILEINFO_MIME_TYPE);
      $mime = (string) finfo_file($fi, $file['tmp_name']);
      finfo_close($fi);
    }
    if (!isset(self::ALLOWED_MIME[$mime])) {
      KabaroLogger::log('WARN', 'doc_upload_rejected', array(
        'reason'     => 'mime',
        'request_id' => substr($requestId, 0, 12) . '...',
      ));
      return array(415, array('ok' => false, 'error' => 'unsupported_media_type'));
    }

    $scan = self::clamScan($file['tmp_name'], $cfg);
    if ($scan === 'infected' || $scan === 'scan_failed') {
      return array(422, array('ok' => false, 'error' => 'scan_failed'));
    }

    $docId = self::uuid4();
    $plain = file_get_contents($file['tmp_name']);
    if ($plain === false) return array(503, array('ok' => false, 'error' => 'service_unavailable'));
    if (!is_dir($dir)) @mkdir($dir, 0770, true);
    $blob = self::encrypt($plain, $docId, $key);
    $docFile = $dir . '/' . $docId . '.bin';
    if (@file_put_contents($docFile, $blob, LOCK_EX) === false || !@chmod($docFile, 0600)) {
      KabaroLogger::log('ERROR', 'doc_write_failed', array('dir' => 1));
      return array(503, array('ok' => false, 'error' => 'service_unavailable'));
    }

    // Claim code: same Crockford generator as the recovery code; only the
    // SHA-256 hash is stored (plaintext shown ONCE, exactly like the
    // recovery code — the accountless path back to this request).
    $claim = KabaroVerify::recoveryGenerate();
    try {
      $up = $pdo->prepare('UPDATE verification_requests SET agency_id = ?, claim_code_hash = ?, status = \'review\' WHERE request_id = ? AND status = \'pending\'');
      $up->execute(array($agencyId, KabaroVerify::recoveryHash($claim), $requestId));
      if ($up->rowCount() === 0) {
        @unlink($docFile);
        return array(400, array('ok' => false, 'error' => 'invalid_request'));
      }
      $ins = $pdo->prepare('INSERT INTO verification_documents (doc_id, request_id, mime, size_bytes, sha256, scan_status) VALUES (?, ?, ?, ?, ?, ?)');
      $ins->execute(array($docId, $requestId, $mime, strlen($plain), hash('sha256', $plain), $scan));
    } catch (Throwable $e) {
      @unlink($docFile);
      error_log('KabaroReview upload persist: ' . $e->getMessage());
      return array(503, array('ok' => false, 'error' => 'service_unavailable'));
    }
    return array(200, array(
      'ok'          => true,
      'request_id'  => $requestId,
      'agency_id'   => $agencyId,
      'doc_id'      => $docId,
      'scan_status' => $scan,
      'claim_code'  => $claim,
    ));
  }
  // ── Audit + misconduct safeguards (G3) ───────────────────────────────────

  /** Append one audit row with an explicit UTC timestamp (never PII). */
  public static function logAccess ($pdo, $reviewerId, $requestId, $action, $ip, $userAgent, $docId = null) {
    $st = $pdo->prepare('INSERT INTO document_access_log (reviewer_id, request_id, doc_id, action, reviewer_ip, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $st->execute(array(
      substr((string) $reviewerId, 0, 36),
      substr((string) $requestId, 0, 36),
      $docId !== null ? substr((string) $docId, 0, 36) : null,
      substr((string) $action, 0, 20),
      substr((string) $ip, 0, 45),
      substr((string) $userAgent, 0, 255),
      gmdate('Y-m-d H:i:s'),
    ));
  }

  /**
   * Reviewer document-view count inside VIEW_RATE_WINDOW (default 1h).
   * Misconduct / compromise detector: callers (Stage B endpoints) MUST call
   * this on every view; when it exceeds VIEW_RATE_LIMIT the endpoint logs
   * reviewer_view_rate_exceeded and refuses further views this window.
   */
  public static function reviewerViewCount ($pdo, $reviewerId) {
    $st = $pdo->prepare('SELECT COUNT(*) AS c FROM document_access_log WHERE reviewer_id = ? AND action = \'view\' AND created_at >= ?');
    $st->execute(array(substr((string) $reviewerId, 0, 36), gmdate('Y-m-d H:i:s', time() - self::VIEW_RATE_WINDOW)));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    $st->closeCursor();
    return (int) ($row['c'] ?? 0);
  }

  public static function viewRateExceeded ($pdo, $reviewerId) {
    return self::reviewerViewCount($pdo, $reviewerId) > self::VIEW_RATE_LIMIT;
  }

  // ── Agency isolation (the query Stage B MUST use for every queue view) ───
  // Returns ONLY this agency's in-flight requests. Reviewers scoped to a
  // different agency_id can never see another agency's applicants through
  // this path — proven by test (stage_a_test.php, isolation section).

  public static function queueForAgency ($pdo, $agencyId) {
    $st = $pdo->prepare('SELECT request_id, status, created_at FROM verification_requests WHERE agency_id = ? AND status IN (\'review\',\'pending\') ORDER BY created_at ASC');
    $st->execute(array(substr((string) $agencyId, 0, 36)));
    return $st->fetchAll(PDO::FETCH_ASSOC);
  }

  // ── Retention purge (G4) — cron/called by Stage C; tested here directly ──

  /**
   * Deletes document FILES + marks index rows deleted_at when:
   *  - the request was decided more than DOC_RETENTION_HOURS ago, OR
   *  - the request expired (> REQUEST_TTL_DAYS) without any decision.
   * Audit rows are NOT deleted here (12-month retention is a separate job).
   * Returns number of documents purged.
   */
  public static function purgeExpiredDocuments ($pdo, $dir, $now = null) {
    $t = $now !== null ? (int) $now : time();
    $cutoffDecision = gmdate('Y-m-d H:i:s', $t - self::DOC_RETENTION_HOURS * 3600);
    $cutoffAbandon  = gmdate('Y-m-d H:i:s', $t - self::REQUEST_TTL_DAYS * 86400);
    $st = $pdo->prepare('SELECT d.doc_id, d.request_id, d.deleted_at FROM verification_documents d
      JOIN verification_requests r ON r.request_id = d.request_id
      WHERE d.deleted_at IS NULL
        AND ( (r.decided_at IS NOT NULL AND r.decided_at <= :cut1)
           OR (r.decided_at IS NULL AND r.expires_at <= :cut2) )');
    $st->execute(array(':cut1' => $cutoffDecision, ':cut2' => $cutoffAbandon));
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    $n = 0;
    $upd = $pdo->prepare('UPDATE verification_documents SET deleted_at = ? WHERE doc_id = ?');
    foreach ($rows as $row) {
      // Retry unlink: freshly-written files are transiently held open by
      // Windows AV / OneDrive sync; a 3-attempt retry absorbs that.
      for ($i = 0; $i < 3; $i++) {
        if (@unlink($dir . '/' . $row['doc_id'] . '.bin')) break;
        usleep(100000);
      }
      $upd->execute(array(gmdate('Y-m-d H:i:s', $t), $row['doc_id']));
      $n++;
    }
    if ($n > 0) KabaroLogger::log('INFO', 'doc_purge', array('count' => $n));
    return $n;
  }

  /** For tests/ops: current locked policy, printable. */
  public static function policySummary () {
    return array(
      'doc_retention_hours' => self::DOC_RETENTION_HOURS,
      'audit_log_months'    => self::AUDIT_LOG_MONTHS,
      'view_rate_limit'     => self::VIEW_RATE_LIMIT,
      'max_doc_mb'          => self::MAX_DOC_MB,
      'request_ttl_days'    => self::REQUEST_TTL_DAYS,
      'review_turnaround'   => self::REVIEW_TURNAROUND,
    );
  }

  public static function uuid4 () {
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return sprintf('%s-%s-%s-%s-%s',
      bin2hex(substr($b, 0, 4)), bin2hex(substr($b, 4, 2)),
      bin2hex(substr($b, 6, 2)), bin2hex(substr($b, 8, 2)),
      bin2hex(substr($b, 10, 6)));
  }
}