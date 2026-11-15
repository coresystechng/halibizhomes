CREATE TABLE IF NOT EXISTS flexown_eligibility (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference CHAR(15) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  submission_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(190) NULL,
  applicant_type VARCHAR(20) NULL,
  company_name VARCHAR(190) NULL,
  property_type VARCHAR(20) NOT NULL,
  preferred_property VARCHAR(190) NULL,
  intended_use VARCHAR(20) NULL,
  preferred_handover_date DATE NULL,
  preferred_term_months TINYINT UNSIGNED NULL,
  preferred_payment_frequency VARCHAR(12) NULL,
  deposit_readiness VARCHAR(12) NULL,
  status ENUM('received', 'needs_follow_up', 'approved', 'declined') NOT NULL DEFAULT 'received',
  review_version INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_flexown_reference (reference),
  UNIQUE KEY uq_flexown_submission (submission_key),
  KEY idx_flexown_status_id (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS flexown_eligibility_reviews (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  eligibility_id INT UNSIGNED NOT NULL,
  previous_status ENUM('received', 'needs_follow_up', 'approved', 'declined') NOT NULL,
  status ENUM('received', 'needs_follow_up', 'approved', 'declined') NOT NULL,
  reviewer_id INT UNSIGNED NOT NULL,
  reviewer_username VARCHAR(80) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_flexown_review_application (eligibility_id, id),
  CONSTRAINT fk_flexown_review_application FOREIGN KEY (eligibility_id)
    REFERENCES flexown_eligibility (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
