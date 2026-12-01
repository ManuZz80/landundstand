INSERT INTO settings (setting_key, setting_value) VALUES
('ads_mobile_top_slot', ''),
('ads_mobile_bottom_slot', ''),
('ads_mobile_top_enabled', '1'),
('ads_mobile_bottom_enabled', '1')
ON DUPLICATE KEY UPDATE setting_value = settings.setting_value;
