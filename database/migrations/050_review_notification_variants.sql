ALTER TABLE operator_broadcasts
    MODIFY COLUMN message_type ENUM('feature','operational','general','review') NOT NULL,
    ADD COLUMN IF NOT EXISTS review_id BIGINT UNSIGNED NULL AFTER id,
    ADD COLUMN IF NOT EXISTS notification_variant_id VARCHAR(8) NULL AFTER operational_reason,
    ADD COLUMN IF NOT EXISTS rating TINYINT UNSIGNED NULL AFTER notification_variant_id,
    ADD COLUMN IF NOT EXISTS review_comment TEXT NULL AFTER body,
    ADD COLUMN IF NOT EXISTS action_url VARCHAR(1000) NULL AFTER review_comment,
    ADD UNIQUE INDEX IF NOT EXISTS uq_operator_broadcast_review (review_id),
    ADD CONSTRAINT fk_operator_broadcast_review FOREIGN KEY (review_id) REFERENCES stand_reviews(id) ON DELETE CASCADE;

CREATE TABLE IF NOT EXISTS review_notification_variant_state (
    stand_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    remaining_variant_ids JSON NOT NULL,
    last_variant_id VARCHAR(8) NULL,
    consecutive_uses TINYINT UNSIGNED NOT NULL DEFAULT 0,
    cycle_number INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (stand_id, rating),
    CONSTRAINT fk_review_variant_state_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE,
    CONSTRAINT chk_review_variant_state_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
