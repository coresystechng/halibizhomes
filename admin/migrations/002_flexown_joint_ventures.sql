CREATE TABLE IF NOT EXISTS joint_ventures (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference VARCHAR(15) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  submission_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  legacy_contact_id INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  company_name VARCHAR(190) NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(50) NOT NULL,
  property_type VARCHAR(120) NULL,
  property_location VARCHAR(190) NULL,
  message TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_joint_venture_reference (reference),
  UNIQUE KEY uq_joint_venture_submission (submission_key),
  UNIQUE KEY uq_joint_venture_legacy_contact (legacy_contact_id),
  KEY idx_joint_venture_created (created_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Copy earlier Flexown joint venture enquiries. Keep the original records for existing links.
INSERT INTO joint_ventures (
  reference, legacy_contact_id, name, email, phone, company_name,
  property_type, property_location, message, created_at
)
SELECT
  CONCAT('JV-L', LPAD(HEX(id), 8, '0')),
  id,
  name,
  email,
  phone,
  CASE WHEN LEFT(first_line, 9) = 'Company: ' THEN NULLIF(SUBSTRING(first_line, 10), '') END,
  CASE WHEN LEFT(property_line, 15) = 'Property type: ' THEN NULLIF(SUBSTRING(property_line, 16), '') END,
  CASE WHEN LEFT(location_line, 19) = 'Property location: ' THEN NULLIF(SUBSTRING(location_line, 20), '') END,
  CASE
    WHEN LEFT(property_line, 15) <> 'Property type: ' OR LEFT(location_line, 19) <> 'Property location: ' THEN body
    WHEN details_start > 0 THEN SUBSTRING(body, details_start + CHAR_LENGTH(CONCAT(CHAR(10, 10), 'Additional details:', CHAR(10))))
    ELSE NULL
  END,
  created_at
FROM (
  SELECT
    message_lines.*,
    CASE WHEN LEFT(first_line, 9) = 'Company: ' THEN second_line ELSE first_line END AS property_line,
    CASE WHEN LEFT(first_line, 9) = 'Company: ' THEN third_line ELSE second_line END AS location_line,
    LOCATE(CONCAT(CHAR(10, 10), 'Additional details:', CHAR(10)), body) AS details_start
  FROM (
    SELECT
      original.*,
      SUBSTRING_INDEX(body, CHAR(10), 1) AS first_line,
      SUBSTRING_INDEX(SUBSTRING_INDEX(body, CHAR(10), 2), CHAR(10), -1) AS second_line,
      SUBSTRING_INDEX(SUBSTRING_INDEX(body, CHAR(10), 3), CHAR(10), -1) AS third_line
    FROM (
      SELECT id, name, email, phone, created_at,
        REPLACE(REPLACE(message, CHAR(13, 10), CHAR(10)), CHAR(13), CHAR(10)) AS body
      FROM contact_inquiries
      WHERE source_page = 'flexown' AND subject = 'Flexown Joint Venture'
    ) AS original
  ) AS message_lines
) AS previous
ON DUPLICATE KEY UPDATE legacy_contact_id = joint_ventures.legacy_contact_id;
