ALTER TABLE stand_news
    ADD COLUMN IF NOT EXISTS image_file_name VARCHAR(190) NULL AFTER body,
    ADD COLUMN IF NOT EXISTS image_mime_type VARCHAR(60) NULL AFTER image_file_name,
    ADD COLUMN IF NOT EXISTS image_width INT UNSIGNED NULL AFTER image_mime_type,
    ADD COLUMN IF NOT EXISTS image_height INT UNSIGNED NULL AFTER image_width;
