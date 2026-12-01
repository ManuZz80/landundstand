ALTER TABLE stands
    ADD COLUMN IF NOT EXISTS fixed_news_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER restocked_at;

ALTER TABLE stand_news
    ADD COLUMN IF NOT EXISTS is_fixed TINYINT(1) NOT NULL DEFAULT 0 AFTER is_automatic,
    ADD INDEX IF NOT EXISTS idx_news_fixed (stand_id, status, is_fixed, published_at);

UPDATE stand_news news
JOIN (
    SELECT stand_id, MIN(id) AS news_id
    FROM stand_news
    WHERE status = 'published'
      AND image_file_name IS NOT NULL
    GROUP BY stand_id
) first_image ON first_image.news_id = news.id
SET news.is_fixed = 1;
