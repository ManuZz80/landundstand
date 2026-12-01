UPDATE stand_news
SET expires_at = DATE_ADD(published_at, INTERVAL 24 HOUR)
WHERE status = 'published'
  AND is_fixed = 0
  AND expires_at IS NULL;
