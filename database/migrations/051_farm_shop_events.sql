CREATE TABLE IF NOT EXISTS stand_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(160) NOT NULL,
    event_date DATE NOT NULL,
    start_time TIME NULL,
    end_time TIME NULL,
    description VARCHAR(500) NULL,
    status ENUM('active','removed') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_stand_events_upcoming (stand_id, status, event_date, start_time),
    CONSTRAINT fk_stand_events_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE stands s
JOIN provider_types previous_type ON previous_type.id = s.provider_type_id AND previous_type.slug = 'farm-shop'
JOIN provider_types commercial_type ON commercial_type.slug = 'commercial'
SET s.provider_type_id = commercial_type.id,
    s.sale_type = 'farm_shop';

UPDATE provider_types
SET public_label = 'Hofladen', is_active = 0
WHERE slug = 'farm-shop';
