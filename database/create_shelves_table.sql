-- Create access_modes table for mode_code access control
-- Database name should be defined in config.php (outside git)

CREATE TABLE IF NOT EXISTS access_modes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mode_id VARCHAR(40) UNIQUE NOT NULL COMMENT '40-character random access code',
    mode_name VARCHAR(50) NOT NULL COMMENT 'Mode name (view, edit, admin)',
    user_name VARCHAR(100) NOT NULL DEFAULT 'Benutzer' COMMENT 'Name shown with marks',
    marker_color CHAR(7) NOT NULL DEFAULT '#e74c3c' COMMENT 'Marker color in RGB hex',
    flag_mark TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'May set and remove marks',
    flag_shelf_admin TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'May create and delete shelves',
    flag_shelf_image TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'May add and delete images',
    flag_rotate TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'May rotate images',
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Whether this mode is active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mode_id (mode_id),
    INDEX idx_mode_name (mode_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create shelves table
CREATE TABLE IF NOT EXISTS shelves (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ort VARCHAR(255) NOT NULL COMMENT 'Location/shelf location',
    name VARCHAR(255) NOT NULL COMMENT 'Shelf name',
    last_visit DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last visit timestamp',
    images LONGTEXT COMMENT 'Images (store URLs or JSON array)',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Created timestamp',
    INDEX idx_name (name),
    INDEX idx_ort (ort)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create shelf_images table for storing individual shelf images
CREATE TABLE IF NOT EXISTS shelf_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shelf_id INT NOT NULL COMMENT 'Reference to shelf',
    image_path VARCHAR(500) NOT NULL COMMENT 'Path to image file (uploads/...)',
    rotation SMALLINT NOT NULL DEFAULT 0 COMMENT 'Clockwise rotation in degrees',
    ocr_text LONGTEXT DEFAULT NULL COMMENT 'Recognized text; NULL means pending',
    taken_at DATETIME DEFAULT NULL COMMENT 'Capture date from EXIF, upload time as fallback',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Upload timestamp',
    FOREIGN KEY (shelf_id) REFERENCES shelves(id) ON DELETE CASCADE,
    INDEX idx_shelf_id (shelf_id),
    UNIQUE KEY idx_shelf_image (shelf_id, id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS image_marks (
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

-- Insert default access modes (replace with your own secure codes)
INSERT INTO access_modes (mode_id, mode_name, is_active, user_name, marker_color, flag_mark, flag_shelf_admin, flag_shelf_image, flag_rotate) VALUES
('view_mode_1234567890123456789012345678901234567890', 'view', TRUE, 'View', '#005bbb', 0, 0, 0, 0),
('edit_mode_1234567890123456789012345678901234567890', 'edit', TRUE, 'Edit', '#14833b', 1, 0, 1, 1),
('admin_mode_1234567890123456789012345678901234567890', 'admin', TRUE, 'Admin', '#a426a0', 1, 1, 1, 1)
ON DUPLICATE KEY UPDATE is_active = VALUES(is_active);
