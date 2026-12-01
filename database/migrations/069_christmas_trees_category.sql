INSERT INTO categories (slug, name, icon, sort_order, is_active) VALUES
('weihnachtsbaeume', 'Weihnachtsbäume', '🎄', 145, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon),
    sort_order = VALUES(sort_order),
    is_active = VALUES(is_active);
