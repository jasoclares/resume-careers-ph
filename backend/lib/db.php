<?php
/**
 * Minimal PDO/MySQL helper for Kabaro Resume Builder.
 * Completely optional — PDF export never touches the database.
 */
class KabaroDb {
  private static $pdo = null;

  /** Returns a shared PDO connection, or null when DB is not configured/unavailable. */
  public static function connect ($cfg) {
    if (self::$pdo !== null) return self::$pdo;
    $host = isset($cfg['db_host']) ? $cfg['db_host'] : '';
    $name = isset($cfg['db_name']) ? $cfg['db_name'] : '';

    // Dev-only SQLite fallback when no MySQL is configured
    $useSqlite = (getenv('KABARO_DEV_DB') === 'sqlite') && !$cfg['db_configured'];

    try {
      if ($useSqlite) {
        $dir = __DIR__ . '/../.data';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        // Shared dev DB with KabaroVerify — single file for all modules
        $pdo = new PDO('sqlite:' . $dir . '/kabaro-dev.sqlite', null, null, array(
          PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
          PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
          PDO::ATTR_EMULATE_PREPARES   => false,
        ));
        // Multiple dev connections share one SQLite file — avoid lock errors.
        $pdo->exec('PRAGMA busy_timeout=5000');
      } else {
        if ($host === '' || $name === '') return null;
        $dsn = 'mysql:host=' . $host . ';port=' . (int) $cfg['db_port'] . ';dbname=' . $name . ';charset=utf8mb4';
        $pdo = new PDO($dsn, (string) ($cfg['db_user'] ?? ''), (string) ($cfg['db_password'] ?? ''), array(
          PDO::ATTR_ERRMODE          => PDO::ERRMODE_EXCEPTION,
          PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
          PDO::ATTR_EMULATE_PREPARES => false,
        ));
      }
      $pdo->query('SELECT 1');
      self::$pdo = $pdo;
      self::ensureSchema(self::$pdo);
      return self::$pdo;
    } catch (Exception $e) {
      error_log('KabaroDb: ' . $e->getMessage());
      self::$pdo = null;
      return null;
    }
  }

  /** True only when the DB is configured and reachable. */
  public static function available ($cfg) {
    return self::connect($cfg) !== null;
  }

  /** Portable DDL for the analytics and partner tables (MySQL + SQLite). */
  private static function ensureSchema (PDO $pdo) {
    $sqlite = (strpos($pdo->getAttribute(PDO::ATTR_DRIVER_NAME), 'sqlite') !== false);
    $intPrimary = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $timestampDefault = $sqlite ? "TEXT NOT NULL DEFAULT (date('now'))" : 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP';
    $jsonCol = $sqlite ? 'TEXT NOT NULL' : 'JSON NOT NULL';

    $stmts = array(
      "CREATE TABLE IF NOT EXISTS analytics_events (
        event_id      $intPrimary,
        event_type    VARCHAR(50)   NOT NULL,
        rank_class    VARCHAR(100),
        country_bucket VARCHAR(100),
        exp_bucket    VARCHAR(50),
        -- vessel_type locked to broad categories only (no exact GRT / specific
        -- vessel names) to prevent re-id when combined with rank/region.
        vessel_type   VARCHAR(100) CHECK(vessel_type IS NULL OR vessel_type IN ('Bulk Carrier','Container Ship','Tanker','General Cargo','Ro-Ro','LNG Carrier','Passenger Ship','Offshore Supply')),
        -- cert_class: certificate TYPE allow-list only (never the NUMBER).
        cert_class    VARCHAR(50)  CHECK(cert_class IS NULL OR cert_class IN ('STCW','COC','Medical','Safety','Other')),
        -- education_level: allow-list derived from resume Degree.
        education_level VARCHAR(50) CHECK(education_level IS NULL OR education_level IN ('High School','Diploma','Associate','Bachelor','Master','Doctorate','Other')),
        -- grad_year_bucket: RANGE bucket (never the exact 4-digit year).
        grad_year_bucket VARCHAR(50) CHECK(grad_year_bucket IS NULL OR grad_year_bucket IN ('before_2000','2000-2009','2010-2019','2020+')),
        event_at      DATE          NOT NULL,
        created_at    $timestampDefault
      )",
      "CREATE TABLE IF NOT EXISTS partner_keys (
        partner_id        VARCHAR(36)  NOT NULL PRIMARY KEY,
        api_key_hash      CHAR(64)     NOT NULL UNIQUE,
        partner_name      VARCHAR(255) NOT NULL,
        quota_per_quarter INTEGER      NOT NULL DEFAULT 100,
        status            VARCHAR(20)  NOT NULL DEFAULT 'active',
        created_at        $timestampDefault
      )",
      "CREATE TABLE IF NOT EXISTS partner_quota_usage (
        partner_id    VARCHAR(36) NOT NULL,
        quarter_key   VARCHAR(7)  NOT NULL,
        query_count   INTEGER     NOT NULL DEFAULT 0,
        last_query_at $timestampDefault,
        PRIMARY KEY (partner_id, quarter_key)
      )"
    );

    // SQLite-compatible index creation
    if ($sqlite) {
      $stmts[] = 'CREATE INDEX IF NOT EXISTS idx_ae_type ON analytics_events(event_type)';
      $stmts[] = 'CREATE INDEX IF NOT EXISTS idx_ae_at ON analytics_events(event_at)';
      $stmts[] = 'CREATE INDEX IF NOT EXISTS idx_kh_hash ON partner_keys(api_key_hash)';
      $stmts[] = 'CREATE INDEX IF NOT EXISTS idx_qu_partner ON partner_quota_usage(partner_id)';
    } else {
      $stmts[] = 'CREATE INDEX IF NOT EXISTS idx_ae_type ON analytics_events(event_type)';
      $stmts[] = 'CREATE INDEX IF NOT EXISTS idx_ae_at ON analytics_events(event_at)';
      $stmts[] = 'CREATE INDEX IF NOT EXISTS idx_ae_agg ON analytics_events(rank_class, country_bucket, exp_bucket)';
    }

    foreach ($stmts as $s) {
      try { $pdo->exec($s); } catch (Throwable $e) { error_log('KabaroDb schema: ' . $e->getMessage()); }
    }
  }
}