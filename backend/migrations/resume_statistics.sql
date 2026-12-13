-- Resume PH Careers anonymous resume statistics
-- Import this file through phpMyAdmin into the dedicated RESUME_DB_NAME database.
-- Safe to rerun: CREATE TABLE IF NOT EXISTS does not alter existing tables.

CREATE TABLE IF NOT EXISTS resume_statistics (
  event_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_type VARCHAR(50) NOT NULL,
  job_category VARCHAR(50) NULL,
  country_bucket VARCHAR(50) NULL,
  exp_bucket VARCHAR(50) NULL,
  education_level VARCHAR(50) NULL,
  grad_year_bucket VARCHAR(50) NULL,
  employment_type VARCHAR(50) NULL,
  event_at DATE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (event_id),
  KEY idx_resume_statistics_event_type_at (event_type, event_at),
  KEY idx_resume_statistics_categories (
    job_category,
    country_bucket,
    exp_bucket,
    education_level,
    grad_year_bucket,
    employment_type
  ),
  KEY idx_resume_statistics_created_at (created_at)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
