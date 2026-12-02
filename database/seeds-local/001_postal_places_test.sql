INSERT INTO postal_places (postal_code, place_name, district, latitude, longitude, source_name, source_license) VALUES
('15936', 'Dahme/Mark', 'Teltow-Fläming', 51.8709, 13.4277, 'Projekt-Funktionsdatensatz', 'Nur lokaler Testbetrieb')
ON DUPLICATE KEY UPDATE latitude = VALUES(latitude), longitude = VALUES(longitude);
