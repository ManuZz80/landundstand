ALTER TABLE administrators
    ADD COLUMN IF NOT EXISTS is_primary TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active;

UPDATE administrators
SET is_primary = 1
WHERE is_primary = 0
  AND id = (
      SELECT oldest.id
      FROM (SELECT id FROM administrators ORDER BY id ASC LIMIT 1) AS oldest
  )
  AND NOT EXISTS (
      SELECT 1
      FROM (SELECT is_primary FROM administrators WHERE is_primary = 1 LIMIT 1) AS existing_primary
  );
