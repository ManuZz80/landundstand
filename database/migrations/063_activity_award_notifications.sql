CREATE TABLE IF NOT EXISTS activity_award_notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    month_start DATE NOT NULL,
    operator_permission_id BIGINT UNSIGNED NOT NULL,
    stand_id BIGINT UNSIGNED NOT NULL,
    email_encrypted TEXT NOT NULL,
    status ENUM('pending','processing','sent','failed','cancelled') NOT NULL DEFAULT 'pending',
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at DATETIME NULL,
    last_error_code VARCHAR(80) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_activity_award_recipient (month_start, operator_permission_id),
    INDEX idx_activity_award_notification_work (status, available_at, id),
    INDEX idx_activity_award_notification_stand (stand_id, month_start),
    CONSTRAINT fk_activity_award_notification_award FOREIGN KEY (month_start) REFERENCES activity_awards(month_start) ON DELETE CASCADE,
    CONSTRAINT fk_activity_award_notification_permission FOREIGN KEY (operator_permission_id) REFERENCES operator_permissions(id) ON DELETE CASCADE,
    CONSTRAINT fk_activity_award_notification_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
