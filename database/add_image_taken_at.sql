-- Run once on existing installations. New installations use create_shelves_table.sql.
-- NULL means the capture date has not been determined yet; the application then uses created_at.
ALTER TABLE shelf_images ADD COLUMN taken_at DATETIME DEFAULT NULL;
