CREATE TABLE IF NOT EXISTS stand_reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NOT NULL,
    visit_date DATE NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    moderation_reason VARCHAR(500) NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME NULL,
    reviewed_by_admin_id BIGINT UNSIGNED NULL,
    published_at DATETIME NULL,
    INDEX idx_stand_reviews_public (stand_id, status, published_at),
    INDEX idx_stand_reviews_moderation (status, submitted_at),
    CONSTRAINT fk_stand_review_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE,
    CONSTRAINT fk_stand_review_admin FOREIGN KEY (reviewed_by_admin_id) REFERENCES administrators(id) ON DELETE SET NULL,
    CONSTRAINT chk_stand_review_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stand_review_reports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    review_id BIGINT UNSIGNED NOT NULL,
    reason ENUM('false_claim','offensive','privacy','unrelated','other') NOT NULL,
    message VARCHAR(1500) NOT NULL,
    status ENUM('open','resolved','rejected') NOT NULL DEFAULT 'open',
    admin_reason VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME NULL,
    reviewed_by_admin_id BIGINT UNSIGNED NULL,
    INDEX idx_stand_review_reports_status (status, created_at),
    CONSTRAINT fk_stand_review_report_review FOREIGN KEY (review_id) REFERENCES stand_reviews(id) ON DELETE CASCADE,
    CONSTRAINT fk_stand_review_report_admin FOREIGN KEY (reviewed_by_admin_id) REFERENCES administrators(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
