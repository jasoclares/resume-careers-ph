<?php
/**
 * Dedicated PDO connection for Resume PH Careers resume statistics.
 *
 * This class intentionally uses only RESUME_DB_* configuration. It does not
 * fall back to KabaroDb or the KABARO_DB_* database.
 */
class ResumeDb {
  private static $pdo = null;

  /** Returns a shared Resume PH Careers PDO connection, or null when unavailable. */
  public static function connect ($cfg) {
    if (self::$pdo !== null) return self::$pdo;
    if (empty($cfg['resume_db_configured'])) return null;

    $host = isset($cfg['resume_db_host']) ? (string) $cfg['resume_db_host'] : '';
    $name = isset($cfg['resume_db_name']) ? (string) $cfg['resume_db_name'] : '';
    $user = isset($cfg['resume_db_user']) ? (string) $cfg['resume_db_user'] : '';
    $password = isset($cfg['resume_db_password']) ? (string) $cfg['resume_db_password'] : '';
    $port = (int) (isset($cfg['resume_db_port']) ? $cfg['resume_db_port'] : 3306);

    if ($host === '' || $name === '' || $user === '') return null;

    try {
      $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=utf8mb4';
      $pdo = new PDO($dsn, $user, $password, array(
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
      ));
      $pdo->query('SELECT 1');
      self::$pdo = $pdo;
      return self::$pdo;
    } catch (Throwable $e) {
      error_log('ResumeDb: ' . $e->getMessage());
      self::$pdo = null;
      return null;
    }
  }

  public static function available ($cfg) {
    return self::connect($cfg) !== null;
  }
}
