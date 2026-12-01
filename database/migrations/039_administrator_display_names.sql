ALTER TABLE administrators
    ADD COLUMN IF NOT EXISTS display_name VARCHAR(160) NULL AFTER email;

