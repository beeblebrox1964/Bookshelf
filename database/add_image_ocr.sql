-- Run once on existing installations after add_image_rotation.sql.
ALTER TABLE shelf_images ADD COLUMN ocr_text LONGTEXT DEFAULT NULL;
