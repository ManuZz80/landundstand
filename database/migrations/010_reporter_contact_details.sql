ALTER TABLE stand_operators
    ADD COLUMN IF NOT EXISTS reporter_first_name_encrypted TEXT NULL AFTER reporter_name_encrypted,
    ADD COLUMN IF NOT EXISTS reporter_last_name_encrypted TEXT NULL AFTER reporter_first_name_encrypted,
    ADD COLUMN IF NOT EXISTS reporter_phone_encrypted TEXT NULL AFTER reporter_email_encrypted;
