INSERT INTO categories (slug, name, icon, sort_order) VALUES
('eier', 'Eier', '🥚', 10),
('kartoffeln', 'Kartoffeln', '🥔', 20),
('obst', 'Obst', '🍎', 30),
('gemuese', 'Gemüse', '🥕', 40),
('blumen', 'Blumen', '🌻', 50),
('pflanzen-setzlinge', 'Pflanzen und Setzlinge', '🌱', 60),
('honig', 'Honig', '🍯', 70),
('marmelade-eingemachtes', 'Marmelade und Eingemachtes', '🫙', 80),
('kuerbisse', 'Kürbisse', '🎃', 90),
('nuesse', 'Nüsse', '🌰', 100),
('deko', 'Deko', '🎀', 110),
('3d-druck', '3D-Druck', '🧊', 120),
('kerzen', 'Kerzen', '🕯️', 130),
('kleine-geschenke', 'Kleine Geschenke', '🎁', 135),
('selbstgemachtes', 'Selbstgemachtes', '🧺', 140),
('weihnachtsbaeume', 'Weihnachtsbäume', '🎄', 145),
('tannengruen', 'Tannengrün', '🌿', 146),
('buecher-zu-verschenken', 'Bücher (zu verschenken)', '📚', 150),
('sonstiges', 'Sonstiges', '●', 160),
('grillfleisch', 'Grillfleisch', '🥩', 170),
('wuerste', 'Würste', '🌭', 180),
('kaese', 'Käse', '🧀', 190),
('milch', 'Milch', '🥛', 200),
('holz', 'Holz', '🪵', 210),
('wild', 'Wild', '🦌', 220),
('spirituosen', 'Spirituosen', '🥃', 230),
('futtermittel', 'Futtermittel', '🌾', 240),
('koerbe', 'Körbe', '🧺', 250),
('oele', 'Öle', '🫒', 260),
('mehl', 'Mehl', '🌾', 270),
('muesli', 'Müsli', '🥣', 280)
ON DUPLICATE KEY UPDATE name = VALUES(name), icon = VALUES(icon), sort_order = VALUES(sort_order);

INSERT INTO settings (setting_key, setting_value) VALUES
('stale_after_days', '180'),
('publication_state', 'Brandenburg'),
('demo_data_enabled', '0')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

