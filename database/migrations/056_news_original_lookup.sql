ALTER TABLE stand_news ADD INDEX IF NOT EXISTS idx_news_original (stand_id, original_digest, published_at);
