ALTER TABLE stand_verifications
    MODIFY proof_file_name VARCHAR(190) NULL,
    ADD COLUMN IF NOT EXISTS proof_deleted_at DATETIME NULL AFTER purge_after;
