INSERT INTO categories (slug, name, icon, sort_order, is_active) VALUES
('holz', 'Holz', '🪵', 210, 1),
('wild', 'Wild', '🦌', 220, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon),
    sort_order = VALUES(sort_order),
    is_active = VALUES(is_active);
