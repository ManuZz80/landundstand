ALTER TABLE stand_verifications
    MODIFY proof_file_name VARCHAR(190) NULL,
    MODIFY proof_mime_type VARCHAR(60) NULL,
    MODIFY proof_width INT UNSIGNED NULL,
    MODIFY proof_height INT UNSIGNED NULL,
    MODIFY proof_sha256 CHAR(64) NULL,
    MODIFY purge_after DATETIME NULL,
    ADD COLUMN IF NOT EXISTS source ENUM('operator_proof','admin_manual') NOT NULL DEFAULT 'operator_proof' AFTER stand_longitude;

ALTER TABLE stand_verifications
    MODIFY source ENUM('operator_proof','admin_manual') NOT NULL DEFAULT 'operator_proof';
