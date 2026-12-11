<?php
/**
 * Kabaro Logger — lightweight file-based observability for staging/production.
 *
 * Critical failure states logged:
 *   - Vendor HMAC mismatches (verify/complete)
 *   - Partner API 429 rate-limit hits
 *   - 500-class errors on verification endpoints
 *   - Quota exhaustion events
 *
 * PII-safe by design: raw request payloads are NEVER logged. Only event
 * types, timestamps, sanitized identifiers, and error codes are recorded.
 */

if (!date_default_timezone_set('UTC')) {
  date_default_timezone_set('UTC');
}

class KabaroLogger {
  const LOG_DIR = __DIR__ . '/../.data/logs';

  /**
   * Log a critical event. $context may contain ONLY sanitized data —
   * no request bodies, no PII, no raw tokens.
   */
  public static function log ($level, $event, array $context = array()) {
    $dir = self::LOG_DIR;
    if (!is_dir($dir)) {
      @mkdir($dir, 0775, true);
    }

    $entry = array(
      'ts'    => gmdate('Y-m-d\TH:i:s\Z'),
      'level' => strtoupper($level),
      'event' => $event,
    );

    // Only allow pre-sanitized scalar context — reject arrays/objects
    // that might accidentally carry PII.
    foreach ($context as $k => $v) {
      if (is_scalar($v) || is_null($v)) {
        $entry['ctx'][$k] = is_string($v) ? substr($v, 0, 200) : $v;
      }
    }

    $line = json_encode($entry, JSON_UNESCAPED_SLASHES) . "\n";
    $file = $dir . '/' . gmdate('Y-m-d') . '.log';
    @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
  }

  // ── convenience methods for each critical state ─────────────────────────

  /** Vendor HMAC token mismatch on /api/verify/complete */
  public static function vendorHmacMismatch ($requestId, $vendorMode) {
    self::log('WARN', 'vendor_hmac_mismatch', array(
      'request_id'  => self::sanitizeId($requestId),
      'vendor_mode' => $vendorMode,
    ));
  }

  /** Partner API 429 rate-limit hit */
  public static function partnerRateLimit ($partnerId, $quarter, $quotaUsed) {
    self::log('WARN', 'partner_rate_limit', array(
      'partner_id'  => self::sanitizeId($partnerId),
      'quarter'     => $quarter,
      'quota_used'  => $quotaUsed,
    ));
  }

  /** 500-class internal error on a verification endpoint */
  public static function verifyInternalError ($path, $errorCode) {
    self::log('ERROR', 'verify_internal_error', array(
      'path'       => $path,
      'error_code' => $errorCode,
    ));
  }

  /** Quota exhaustion event (returning 429) */
  public static function quotaExhausted ($partnerId, $quarter, $limit) {
    self::log('INFO', 'quota_exhausted', array(
      'partner_id' => self::sanitizeId($partnerId),
      'quarter'    => $quarter,
      'limit'      => $limit,
    ));
  }

  // ── helpers ──────────────────────────────────────────────────────────────

  /** Truncate an ID to a safe prefix — never log full identifiers. */
  private static function sanitizeId ($id) {
    $s = substr((string) $id, 0, 12);
    return $s . (strlen((string) $id) > 12 ? '...' : '');
  }
}
