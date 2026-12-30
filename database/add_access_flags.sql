-- Run once on installations with the access_modes table.
ALTER TABLE access_modes
    ADD COLUMN flag_mark TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'May set and remove marks',
    ADD COLUMN flag_shelf_admin TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'May create, edit and delete shelves',
    ADD COLUMN flag_shelf_image TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'May add and delete images',
    ADD COLUMN flag_rotate TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'May rotate images';

-- Preserve the previous permissions of existing accounts
UPDATE access_modes SET
    flag_mark = (mode_name IN ('edit', 'admin')),
    flag_shelf_image = (mode_name IN ('edit', 'admin')),
    flag_rotate = (mode_name IN ('edit', 'admin')),
    flag_shelf_admin = (mode_name = 'admin');
