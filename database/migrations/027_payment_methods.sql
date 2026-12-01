ALTER TABLE stands
    ADD COLUMN IF NOT EXISTS accepts_paypal TINYINT(1) NOT NULL DEFAULT 0 AFTER trust_box,
    ADD COLUMN IF NOT EXISTS paypal_me_url VARCHAR(255) NULL AFTER accepts_paypal,
    ADD COLUMN IF NOT EXISTS accepts_wero TINYINT(1) NOT NULL DEFAULT 0 AFTER paypal_me_url,
    ADD COLUMN IF NOT EXISTS wero_qr_file_name VARCHAR(190) NULL AFTER accepts_wero;
