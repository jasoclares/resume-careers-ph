<?php
/**
 * Kabaro Analytics — privacy-safe maritime workforce analytics engine.
 *
 * PILLAR 1: k-Anonymity (k >= 50)
 *   Every released cell MUST contain at least k=50 profiles. Cells below the
 *   threshold are suppressed entirely (returned as null, never as zero).
 *
 *   Rationale: k=10 is too weak for maritime workforce data. Small cells with
 *   k=10 are vulnerable to dominance attacks (a single contributor >80% of a
 *   cell is still inferable) and differencing attacks across sequential reports.
 *   k=50 provides a meaningful noise floor while keeping trend reports useful.
 *
 * PILLAR 2: Data isolation
 *   This engine ONLY queries the analytics_events table — a PII-free store
 *   containing derived buckets (rank_class, country_bucket, exp_bucket,
 *   vessel_type). It NEVER touches verified_badges, verification_requests,
 *   or any table that can resolve to an individual.
 */

if (!date_default_timezone_set('UTC')) {
  date_default_timezone_set('UTC');
}

class KabaroAnalytics {
  const K_MIN = 50;
  const BIN_SIZE = 10;

  public static function applyKAnonymity (array $buckets) {
    $out = array();
    foreach ($buckets as $key => $count) {
      $c = is_numeric($count) ? (int) $count : 0;
      $out[$key] = ($c < self::K_MIN) ? null : self::binCount($c);
    }
    return $out;
  }

  public static function binCount ($n) {
    return (int) (floor(max(0, (int) $n) / self::BIN_SIZE) * self::BIN_SIZE);
  }

  private static function appendFilter (&$where, &$params, $key, $filters, $clause = null) {
    if (empty($filters[$key])) return;
    $where[] = $clause ?: ($key . ' = ?');
    $params[] = (string) $filters[$key];
  }

  public static function rankAvailability ($pdo, $filters = array()) {
    $where = array('event_type = ?');
    $params = array('verification_completed');
    self::appendFilter($where, $params, 'country_bucket', $filters);
    self::appendFilter($where, $params, 'exp_bucket', $filters);
    self::appendFilter($where, $params, 'since', $filters, 'event_at >= ?');
    $sql = 'SELECT rank_class, COUNT(*) AS cnt FROM analytics_events WHERE '
         . implode(' AND ', $where) . ' GROUP BY rank_class ORDER BY cnt DESC';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $raw = array();
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
      $raw[$row['rank_class'] ?: 'Unspecified'] = (int) $row['cnt'];
    }
    return self::applyKAnonymity($raw);
  }

  public static function seaTimeByVessel ($pdo, $filters = array()) {
    $where = array('event_type = ?');
    $params = array('verification_completed');
    self::appendFilter($where, $params, 'rank_class', $filters);
    self::appendFilter($where, $params, 'since', $filters, 'event_at >= ?');
    $sql = 'SELECT vessel_type, exp_bucket, COUNT(*) AS cnt FROM analytics_events WHERE '
         . implode(' AND ', $where) . ' GROUP BY vessel_type, exp_bucket ORDER BY vessel_type';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $raw = array();
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
      $key = ($row['vessel_type'] ?: 'Unknown') . '|' . ($row['exp_bucket'] ?: 'Unknown');
      $raw[$key] = (int) $row['cnt'];
    }
    return self::applyKAnonymity($raw);
  }

  public static function promotionTimeline ($pdo, $filters = array()) {
    $where = array('event_type = ?');
    $params = array('verification_completed');
    self::appendFilter($where, $params, 'since', $filters, 'event_at >= ?');
    $sql = 'SELECT rank_class, DATE_FORMAT(event_at, "%Y-%m") AS mo, COUNT(*) AS cnt '
         . 'FROM analytics_events WHERE ' . implode(' AND ', $where)
         . ' GROUP BY rank_class, mo ORDER BY mo, rank_class';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $raw = array();
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
      $raw[$row['mo'] . '|' . ($row['rank_class'] ?: 'Unspecified')] = (int) $row['cnt'];
    }
    return self::applyKAnonymity($raw);
  }

  /**
   * Record a PII-free analytics event. Only derived buckets are stored —
   * no name, email, phone, address, document, or raw cert numbers.
   */
  public static function recordEvent ($pdo, $event) {
    // PII-free derived buckets ONLY. The new columns are allow-listed/range-bucketed:
    // cert_class (enum), education_level (enum), grad_year_bucket (range). Vessel,
    // company, school, skills, raw duration and any raw free-text never belong here.
    $cols = array('event_type', 'rank_class', 'country_bucket', 'exp_bucket', 'vessel_type',
                  'cert_class', 'education_level', 'grad_year_bucket', 'event_at');
    $vals = array();
    foreach ($cols as $c) {
      $vals[] = isset($event[$c]) ? (string) $event[$c] : null;
    }
    $placeholders = implode(', ', array_fill(0, count($cols), '?'));
    $sql = 'INSERT INTO analytics_events (' . implode(', ', $cols) . ') VALUES (' . $placeholders . ')';
    $st = $pdo->prepare($sql);
    $st->execute($vals);
    return (int) $pdo->lastInsertId();
  }

  /**
   * Partner report entry point — applies k-anonymity to every cell.
   */
  public static function partnerReport ($pdo, $params = array()) {
    $reportType = isset($params['report_type']) ? (string) $params['report_type'] : 'rank_availability';
    $filters = isset($params['filters']) && is_array($params['filters']) ? $params['filters'] : array();
    switch ($reportType) {
      case 'sea_time_by_vessel':   $data = self::seaTimeByVessel($pdo, $filters); break;
      case 'promotion_timeline':   $data = self::promotionTimeline($pdo, $filters); break;
      default:                     $data = self::rankAvailability($pdo, $filters); break;
    }
    return array(
      'report_type'  => $reportType,
      'generated_at' => gmdate('Y-m-d H:i:s'),
      'k_min'        => self::K_MIN,
      'bin_size'     => self::BIN_SIZE,
      'suppressed'   => count(array_filter($data, function ($v) { return $v === null; })),
      'total_cells'  => count($data),
      'data'         => $data,
    );
  }

  /**
   * Public insights for community features — no API key needed.
   * Same k-anonymity rules; returns only high-level, k-safe aggregates.
   */
  public static function publicInsights ($pdo) {
    $f = array('since' => gmdate('Y-m-d', strtotime('-90 days')));
    return array(
      'generated_at'       => gmdate('Y-m-d H:i:s'),
      'k_min'              => self::K_MIN,
      'rank_availability'  => self::rankAvailability($pdo, $f),
      'sea_time_by_vessel' => self::seaTimeByVessel($pdo, $f),
    );
  }
}
