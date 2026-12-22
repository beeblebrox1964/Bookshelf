-- Run once on existing installations before deploying the image viewer.
ALTER TABLE shelf_images ADD COLUMN rotation SMALLINT NOT NULL DEFAULT 0;
