-- Run once on installations with the shelf_images and access_modes tables.
ALTER TABLE access_modes
    ADD COLUMN user_name VARCHAR(100) NOT NULL DEFAULT 'Benutzer',
    ADD COLUMN marker_color CHAR(7) NOT NULL DEFAULT '#e74c3c';

UPDATE access_modes SET
    user_name = CONCAT('Benutzer ', id),
    marker_color = CASE MOD(id, 6)
        WHEN 0 THEN '#e74c3c'
        WHEN 1 THEN '#005bbb'
        WHEN 2 THEN '#14833b'
        WHEN 3 THEN '#a426a0'
        WHEN 4 THEN '#b05a00'
        ELSE '#006f75'
    END;

ALTER TABLE shelf_images ADD UNIQUE KEY idx_shelf_image (shelf_id, id);

CREATE TABLE image_marks (
    shelf_id INT NOT NULL,
    image_id INT NOT NULL,
    user_id INT NOT NULL,
    mark_no INT NOT NULL,
    x DOUBLE NOT NULL,
    y DOUBLE NOT NULL,
    PRIMARY KEY (shelf_id, image_id, user_id, mark_no),
    FOREIGN KEY (shelf_id, image_id) REFERENCES shelf_images(shelf_id, id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES access_modes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
