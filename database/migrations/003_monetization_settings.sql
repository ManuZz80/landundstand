INSERT INTO settings (setting_key, setting_value) VALUES
('ads_enabled', '0'),
('ads_publisher_id', ''),
('ads_desktop_slot', ''),
('ads_mobile_slot', ''),
('ads_desktop_sidebar', '1'),
('ads_mobile_enabled', '0'),
('ads_auto_side_rails', '0'),
('ads_allow_home', '1'),
('ads_allow_detail', '1'),
('ads_allow_editorial', '1'),
('ads_cmp_status', 'not_configured'),
('ads_cmp_privacy_url', ''),
('ads_domain_approved', '0'),
('ads_privacy_reviewed', '0'),
('ads_test_mode', '1')
ON DUPLICATE KEY UPDATE setting_value = setting_value;

