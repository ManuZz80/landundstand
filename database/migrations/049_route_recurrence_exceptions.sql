ALTER TABLE mobile_route_stops
    ADD COLUMN IF NOT EXISTS recurrence ENUM('weekly','even_weeks','odd_weeks') NOT NULL DEFAULT 'weekly' AFTER weekday;

CREATE TABLE IF NOT EXISTS mobile_route_exceptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    route_stop_id BIGINT UNSIGNED NOT NULL,
    exception_date DATE NOT NULL,
    status ENUM('cancelled') NOT NULL DEFAULT 'cancelled',
    note VARCHAR(300) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_route_stop_exception (route_stop_id, exception_date),
    INDEX idx_route_exception_date (exception_date, status),
    CONSTRAINT fk_route_exception_stop FOREIGN KEY (route_stop_id) REFERENCES mobile_route_stops(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
