ALTER TABLE stands
    ADD COLUMN IF NOT EXISTS closure_kind ENUM('regular','holiday','season','closed') NOT NULL DEFAULT 'regular',
    ADD COLUMN IF NOT EXISTS closure_start DATE NULL,
    ADD COLUMN IF NOT EXISTS closure_end DATE NULL,
    ADD COLUMN IF NOT EXISTS closure_binding TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS closure_note VARCHAR(180) NULL;

ALTER TABLE stand_products
    ADD COLUMN IF NOT EXISTS season_key VARCHAR(32) NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_season_assignment (stand_id,season_key);

ALTER TABLE stand_news
    ADD COLUMN IF NOT EXISTS is_republication TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS original_digest CHAR(64) NULL,
    ADD INDEX IF NOT EXISTS idx_news_award (published_at, status, stand_id);

UPDATE stand_news SET original_digest=SHA2(LOWER(TRIM(REGEXP_REPLACE(body,'[[:space:]]+',' '))),256) WHERE original_digest IS NULL;

CREATE TRIGGER IF NOT EXISTS stand_news_original_digest BEFORE INSERT ON stand_news FOR EACH ROW
    SET NEW.original_digest=SHA2(LOWER(TRIM(REGEXP_REPLACE(NEW.body,'[[:space:]]+',' '))),256);

CREATE TABLE IF NOT EXISTS activity_awards (
    month_start DATE PRIMARY KEY,
    stand_id BIGINT UNSIGNED NULL,
    stand_name VARCHAR(255) NULL,
    news_count INT UNSIGNED NOT NULL,
    INDEX idx_award_stand (stand_id, month_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS operator_activity (
    email_hash CHAR(64) PRIMARY KEY,
    last_login DATETIME(6) NOT NULL,
    due_at DATETIME(6) NOT NULL,
    reminder_state ENUM('pending','claimed','sent','failed') NOT NULL DEFAULT 'pending',
    attempted_at DATETIME NULL,
    INDEX idx_reminder_due (reminder_state, due_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
