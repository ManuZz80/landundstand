CREATE TABLE IF NOT EXISTS operator_confirmation_lifecycles (
    stand_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    reminder_due_at DATETIME NOT NULL,
    reminder_claimed_at DATETIME NULL,
    reminder_sent_at DATETIME NULL,
    delete_after DATETIME NULL,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    last_error_code VARCHAR(80) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_confirmation_reminder_due (reminder_sent_at, reminder_due_at),
    INDEX idx_confirmation_delete_due (delete_after),
    CONSTRAINT fk_confirmation_lifecycle_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO operator_confirmation_lifecycles (stand_id, reminder_due_at)
SELECT s.id, DATE_ADD(s.created_at, INTERVAL 24 HOUR)
FROM stands s
WHERE s.submission_kind = 'self'
  AND s.status IN ('operator_confirmation_pending', 'admin_review')
  AND EXISTS (
      SELECT 1 FROM operator_confirmations pending
      WHERE pending.stand_id = s.id AND pending.confirmed_at IS NULL
  )
  AND NOT EXISTS (
      SELECT 1 FROM operator_confirmations confirmed
      WHERE confirmed.stand_id = s.id AND confirmed.confirmed_at IS NOT NULL
  );
