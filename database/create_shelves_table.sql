-- Create access_modes table for mode_code access control
-- Database name should be defined in config.php (outside git)

CREATE TABLE IF NOT EXISTS access_modes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mode_id VARCHAR(40) UNIQUE NOT NULL COMMENT '40-character random access code',
    mode_name VARCHAR(50) NOT NULL COMMENT 'Mode name (view, edit, admin)',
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
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Upload timestamp',
    FOREIGN KEY (shelf_id) REFERENCES shelves(id) ON DELETE CASCADE,
    INDEX idx_shelf_id (shelf_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default access modes (replace with your own secure codes)
INSERT INTO access_modes (mode_id, mode_name, is_active) VALUES
('view_mode_1234567890123456789012345678901234567890', 'view', TRUE),
('edit_mode_1234567890123456789012345678901234567890', 'edit', TRUE),
('admin_mode_1234567890123456789012345678901234567890', 'admin', TRUE)
ON DUPLICATE KEY UPDATE is_active = VALUES(is_active);
