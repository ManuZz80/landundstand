ALTER TABLE stand_verifications
    ADD COLUMN IF NOT EXISTS processing_consent_at DATETIME NULL AFTER proof_sha256;
