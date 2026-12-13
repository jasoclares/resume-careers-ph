<?php
/**
 * Kabaro Resume Builder — configuration.
 * All values can be overridden with environment variables so no secrets
 * are committed to the repo:
 *   KABARO_DB_HOST      (default: localhost)
 *   KABARO_DB_NAME      (default: empty; set via cPanel/.env)
 *   KABARO_DB_USER      (default: empty; set via cPanel/.env)
 *   KABARO_DB_PASS      (default: '')
 *   KABARO_DB_PORT      (default: 3306)
 * Set all KABARO_DB_* values (real OS env or .env) to connect to MySQL;
 * leave them unset to run WITHOUT a database (PDF export still works).
 */
function kabaro_env ($name, $default) {
  $v = getenv($name);
  return ($v === false || $v === '') ? $default : $v;
}

/**
 * Host-independent .env loader (Stage D).
 *
 * WHY THIS EXISTS (and why .htaccess SetEnv does not reliably work here):
 *   - This host routes /api/* to api/index.php via an Apache *internal
 *     redirect* (RewriteRule). On every internal redirect, Apache renames
 *     ALL pre-existing env vars with a "REDIRECT_" prefix, so a var set by
 *     .htaccess "SetEnv KABARO_VERIFY_MODE manual" arrives at PHP as
 *     "REDIRECT_KABARO_VERIFY_MODE" — and getenv('KABARO_VERIFY_MODE') is
 *     empty. This is standard Apache behaviour, not a config mistake.
 *   - A .env file read DIRECTLY by PHP is unaffected by internal redirects,
 *     needs no Apache module (mod_env/mod_setenvif), and works identically
 *     under Apache+mod_php, PHP-FPM, LiteSpeed, and the built-in dev server.
 *
 * Precedence (highest wins):  real OS env  >  .env file  >  code default.
 * The file is NEVER committed (.gitignored) and only KEY=VALUE pairs are
 * read; existing env vars are left untouched. To activate manual review on
 * the live host, create a .env file (see backend/.env.example) containing:
 *     KABARO_VERIFY_MODE=manual
 */
(function () {
  // Search deploy-root first, then the lib/ dir that houses this file.
  $candidates = array(
    dirname(__DIR__) . '/.env',
    __DIR__ . '/.env',
  );
  $file = null;
  foreach ($candidates as $c) {
    if (is_string($c) && is_file($c) && is_readable($c)) { $file = $c; break; }
  }
  if ($file === null) return;

  $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  if (!is_array($lines)) return;

  foreach ($lines as $raw) {
    $line = trim($raw);
    if ($line === '' || $line[0] === '#') continue;          // blank / comment
    $eq = strpos($line, '=');
    if ($eq === false) continue;                             // not KEY=VALUE
    $key = trim(substr($line, 0, $eq));
    $val = trim(substr($line, $eq + 1));
    if ($key === '') continue;
    // Strip optional surrounding quotes:  VALUE, "VALUE", 'VALUE'
    if (strlen($val) >= 2 && $val[0] === '"' && $val[strlen($val) - 1] === '"') {
      $val = substr($val, 1, -1);
    } elseif (strlen($val) >= 2 && $val[0] === "'" && $val[strlen($val) - 1] === "'") {
      $val = substr($val, 1, -1);
    }
    // Do not clobber a real OS/apache-set env var.
    if (getenv($key) !== false) continue;
    @putenv($key . '=' . $val);
  }
})();

  // ── Database (MySQL for production) ────────────────────────────────────
  // Resolved via kabaro_env: real OS env > .env (loaded above) > code default.
  $dbHost     = kabaro_env('KABARO_DB_HOST', 'localhost');
  $dbName     = kabaro_env('KABARO_DB_NAME', '');
  $dbUser     = kabaro_env('KABARO_DB_USER', '');
  $dbPassword = kabaro_env('KABARO_DB_PASS', '');
  $dbPort     = (int) kabaro_env('KABARO_DB_PORT', '3306');

  // The DB counts as "configured" only when the connection env vars are
  // actually supplied (real OS environment, or .env loaded via kabaro_env
  // above). Code defaults alone do not configure the DB — local development
  // without .env runs without a database, and PDF export never needs one.
  $dbConfigured = (getenv('KABARO_DB_HOST') !== false)
               && (getenv('KABARO_DB_NAME') !== false)
               && (getenv('KABARO_DB_USER') !== false);

  // ── Resume PH Careers statistics database (separate from KabaroDb) ──────
  // These values are intentionally independent from KABARO_DB_*.
  $resumeDbHost = kabaro_env('RESUME_DB_HOST', '');
  $resumeDbName = kabaro_env('RESUME_DB_NAME', '');
  $resumeDbUser = kabaro_env('RESUME_DB_USER', '');
  $resumeDbPassword = kabaro_env('RESUME_DB_PASS', '');
  $resumeDbPort = (int) kabaro_env('RESUME_DB_PORT', '3306');
  $resumeDbConfigured = (getenv('RESUME_DB_HOST') !== false)
                     && (getenv('RESUME_DB_NAME') !== false)
                     && (getenv('RESUME_DB_USER') !== false)
                     && (getenv('RESUME_DB_PASS') !== false)
                     && $resumeDbHost !== ''
                     && $resumeDbName !== ''
                     && $resumeDbUser !== '';

return array(
  'db_host'     => $dbHost,
  'db_name'     => $dbName,
  'db_user'     => $dbUser,
  'db_password' => $dbPassword,
  'db_port'     => $dbPort,
  'db_configured' => $dbConfigured,

  'resume_db_host'     => $resumeDbHost,
  'resume_db_name'     => $resumeDbName,
  'resume_db_user'     => $resumeDbUser,
  'resume_db_password' => $resumeDbPassword,
  'resume_db_port'     => $resumeDbPort,
  'resume_db_configured' => $resumeDbConfigured,

  'max_payload_kb' => 1024,               // reject resume payloads > 1 MB
  'allow_origin'   => kabaro_env('KABARO_CORS_ORIGIN', 'https://resume.ph.careers'),

  'pdf_filename' => 'kabaro-resume.pdf',
  'pdf_author'   => 'Kabaro Ready! Resume Builder',
  'pdf_subject'  => 'Seafarer Curriculum Vitae',

  // ── Verified badge (Stage 3) — vendor seam ────────────────────────────────
  // mock    = local simulated vendor (separate origin, port 8092) for dev/test.
  // sandbox = real vendor test keys (wire their SDK; token check in verify.php).
  // live    = real vendor production keys. Documents NEVER pass through /api/*.
  'verify_mode'         => kabaro_env('KABARO_VERIFY_MODE', 'mock'),
  'verify_widget_url'   => kabaro_env('KABARO_VERIFY_WIDGET_URL', 'http://localhost:8092/widget'),
  'verify_complete_url' => kabaro_env('KABARO_VERIFY_COMPLETE_URL', 'http://localhost:8092/upload'),
  'verify_mock_secret'  => kabaro_env('KABARO_VERIFY_MOCK_SECRET', 'dev-only-mock-secret-change-me'),

  // ── Analytics + Partner API (Stage 4) ─────────────────────────────────
  'k_min'               => (int) kabaro_env('KABARO_K_MIN', '10'),
  'bin_size'            => (int) kabaro_env('KABARO_BIN_SIZE', '10'),
  'default_partner_quota' => (int) kabaro_env('KABARO_PARTNER_QUOTA', '100'),

  // ── Staging/Production env (Stage 5) ───────────────────────────────────
  'verify_widget_origin' => kabaro_env('KABARO_VERIFY_WIDGET_ORIGIN', 'http://localhost:8092'),

  // ── Founding sponsors (file-based, KABARO_SPONSORS_DIR) ────────────────────
  'sponsors_dir'      => kabaro_env('KABARO_SPONSORS_DIR', ''),
  'sponsors_base_url' => kabaro_env('KABARO_PUBLIC_BASE_URL', 'https://resume.ph.careers'),
  'log_level'            => kabaro_env('KABARO_LOG_LEVEL', 'INFO'),

  // ── Manual review (Stage A) — documents at rest ──────────────────────────
  // doc_dir MUST be outside the web root (boot refuses web-root paths).
  // doc_key: base64 of 32 random bytes; unset => document endpoints fail
  // closed (nothing is ever stored unencrypted). clamav_path: absolute path
  // to clamscan/clamdscan; empty => uploads are recorded scan_status
  // 'skipped' (documented residual risk, never silent).
  'doc_dir'     => kabaro_env('KABARO_DOC_DIR', ''),
  'doc_key'     => kabaro_env('KABARO_DOC_KEY', ''),
  'clamav_path' => kabaro_env('KABARO_CLAMAV_PATH', ''),
  'max_doc_mb'  => (int) kabaro_env('KABARO_MAX_DOC_MB', '10'),
  'cron_purge_secret' => kabaro_env('KABARO_CRON_PURGE_SECRET', 'dev-only-change-me-prod'),
);
