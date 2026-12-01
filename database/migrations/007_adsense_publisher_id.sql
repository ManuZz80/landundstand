INSERT INTO settings (setting_key, setting_value)
VALUES ('ads_publisher_id', 'ca-pub-4012135515995387')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
