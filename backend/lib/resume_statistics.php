<?php
/**
 * Validation and insertion for anonymous Resume PH Careers statistics.
 */
class ResumeStatistics {
  private static $allowedKeys = array(
    'event_type',
    'job_category',
    'country_bucket',
    'exp_bucket',
    'education_level',
    'grad_year_bucket',
    'employment_type',
    'event_at',
  );

  private static $allowedCategories = array(
    'job_category' => array(
      'IT',
      'Healthcare',
      'Education',
      'Engineering',
      'Business',
      'Finance',
      'Hospitality',
      'Construction',
      'Government',
      'Sales and Marketing',
      'Manufacturing',
      'Transportation and Logistics',
      'Other',
    ),
    'country_bucket' => array('Philippines', 'Overseas', 'Other'),
    'exp_bucket' => array('0-2_years', '2-5_years', '5-10_years', '10+_years'),
    'education_level' => array(
      'Elementary',
      'High School',
      'Vocational',
      'Diploma',
      "Bachelor's",
      "Master's",
      'Doctorate',
      'Other',
    ),
    'grad_year_bucket' => array('before_2000', '2000-2009', '2010-2019', '2020+'),
    'employment_type' => array(
      'Full-time',
      'Part-time',
      'Contract',
      'Freelance',
      'Self-employed',
      'Other',
    ),
  );

  /**
   * Returns [ok, cleanEvent, errors].
   * Unexpected properties are rejected before database access.
   */
  public static function validate ($body) {
    if (!is_array($body)) {
      return array(false, array(), array('Request body must be a JSON object.'));
    }

    $errors = array();
    foreach (array_keys($body) as $key) {
      if (!in_array($key, self::$allowedKeys, true)) {
        $errors[] = 'Unexpected property: ' . $key;
      }
    }

    if (!isset($body['event_type']) || $body['event_type'] !== 'resume_downloaded') {
      $errors[] = 'event_type must be resume_downloaded.';
    }

    $eventAt = isset($body['event_at']) ? $body['event_at'] : null;
    if (!is_string($eventAt) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventAt)) {
      $errors[] = 'event_at must be a YYYY-MM-DD date.';
    } else {
      $date = DateTime::createFromFormat('!Y-m-d', $eventAt);
      if (!$date || $date->format('Y-m-d') !== $eventAt) {
        $errors[] = 'event_at must be a valid YYYY-MM-DD date.';
      }
    }

    $clean = array(
      'event_type' => 'resume_downloaded',
      'job_category' => null,
      'country_bucket' => null,
      'exp_bucket' => null,
      'education_level' => null,
      'grad_year_bucket' => null,
      'employment_type' => null,
      'event_at' => $eventAt,
    );

    foreach (self::$allowedCategories as $key => $allowed) {
      if (!array_key_exists($key, $body) || $body[$key] === null) {
        continue;
      }
      if (!is_string($body[$key]) || !in_array($body[$key], $allowed, true)) {
        $errors[] = $key . ' contains an unsupported category.';
        continue;
      }
      $clean[$key] = $body[$key];
    }

    return array(count($errors) === 0, $clean, $errors);
  }

  /** Insert one PII-free statistics event using a prepared statement. */
  public static function record (PDO $pdo, array $event) {
    $sql = 'INSERT INTO resume_statistics (
      event_type,
      job_category,
      country_bucket,
      exp_bucket,
      education_level,
      grad_year_bucket,
      employment_type,
      event_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
    $st = $pdo->prepare($sql);
    $st->execute(array(
      $event['event_type'],
      $event['job_category'],
      $event['country_bucket'],
      $event['exp_bucket'],
      $event['education_level'],
      $event['grad_year_bucket'],
      $event['employment_type'],
      $event['event_at'],
    ));
    return (int) $pdo->lastInsertId();
  }
}
