ALTER TABLE stand_news
    ADD COLUMN IF NOT EXISTS expires_at DATETIME NULL AFTER published_at,
    ADD INDEX IF NOT EXISTS idx_news_expiration (stand_id, status, is_fixed, expires_at, published_at);
