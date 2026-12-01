CREATE TABLE IF NOT EXISTS mail_relay_conversations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    requester_name_encrypted TEXT NOT NULL,
    requester_email_encrypted TEXT NOT NULL,
    operator_email_encrypted TEXT NOT NULL,
    status ENUM('active','closed') NOT NULL DEFAULT 'active',
    expires_at DATETIME NOT NULL,
    last_message_at DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_mail_relay_expiry (status, expires_at),
    INDEX idx_mail_relay_stand (stand_id, created_at),
    CONSTRAINT fk_mail_relay_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mail_relay_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id BIGINT UNSIGNED NOT NULL,
    message_hash CHAR(64) NOT NULL UNIQUE,
    direction ENUM('requester_to_operator','operator_to_requester') NOT NULL,
    processed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mail_relay_message_conversation (conversation_id, processed_at),
    CONSTRAINT fk_mail_relay_message_conversation FOREIGN KEY (conversation_id) REFERENCES mail_relay_conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
