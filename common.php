<?php
/**
 * Gemeinsame Funktionen und Einstellungen der Bookshelf-Anwendung
 * Lädt config.php, das DB_HOST, DB_USER, DB_PASS, DB_NAME und DEBUG_MODE definiert.
 * Funktionen gehören ausschließlich in diese Datei, nie in config.php.
 */

require_once __DIR__ . '/config.php';

// Upload-Konfiguration
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10 MB
define('ALLOWED_MIME_TYPES', [
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp',
]);

// Stelle sicher, dass das Upload-Verzeichnis existiert
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', DEBUG_MODE ? 1 : 0);

/**
 * Datenbankverbindung herstellen
 */
function getDBConnection() {
    static $connection = null;
    
    if ($connection === null) {
        try {
            $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($connection->connect_error) {
                throw new Exception("Verbindungsfehler: " . $connection->connect_error);
            }
            
            $connection->set_charset("utf8mb4");
        } catch (Exception $e) {
            die("Fehler beim Verbinden mit der Datenbank: " . $e->getMessage());
        }
    }
    
    return $connection;
}

/**
 * Ermittelt akname und Modus zu einer Mode-ID
 * Der Modus 'normal' wird als 'view' zurückgegeben.
 * @return array|null ['akname' => 'bookshelf', 'mode' => 'view'|'edit'|'admin'] oder null
 */
function getAccessMode($mode_code) {
    if (!is_string($mode_code) || $mode_code === '') {
        return null;
    }

    $stmt = getDBConnection()->prepare("SELECT mode_name FROM access_modes WHERE mode_id = ? AND is_active = TRUE");
    $stmt->bind_param("s", $mode_code);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return null;
    }

    // 'normal' ist ein Alias für den schreibgeschützten Modus 'view'
    $mode = $row['mode_name'] === 'normal' ? 'view' : $row['mode_name'];

    return ['akname' => 'bookshelf', 'mode' => $mode];
}

/**
 * Liefert die Mode-ID für einen bestimmten Modus
 */
function getModeId($mode_name) {
    $stmt = getDBConnection()->prepare("SELECT mode_id FROM access_modes WHERE mode_name = ? AND is_active = TRUE LIMIT 1");
    $stmt->bind_param("s", $mode_name);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row['mode_id'] ?? null;
}

/**
 * Holt alle Regale (Shelves)
 */
function getAllShelves() {
    $stmt = getDBConnection()->prepare("SELECT id, ort, name, last_visit, images, created_at FROM shelves ORDER BY name ASC");
    $stmt->execute();
    $result = $stmt->get_result();
    $shelves = [];
    
    while ($row = $result->fetch_assoc()) {
        $shelves[] = $row;
    }
    
    $stmt->close();
    return $shelves;
}

/**
 * Erstellt ein neues Regal
 */
function addShelf($ort, $name, $images = null) {
    $stmt = getDBConnection()->prepare("INSERT INTO shelves (ort, name, images, last_visit) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("sss", $ort, $name, $images);
    $success = $stmt->execute();
    $stmt->close();

    return $success;
}

/**
 * Aktualisiert ein Regal
 */
function updateShelf($id, $ort, $name, $images = null) {
    $stmt = getDBConnection()->prepare("UPDATE shelves SET ort = ?, name = ?, images = ?, last_visit = NOW() WHERE id = ?");
    $stmt->bind_param("sssi", $ort, $name, $images, $id);
    $success = $stmt->execute();
    $stmt->close();

    return $success;
}

/**
 * Ändert Standort und Name eines Regals, ohne Bilder und letzten Besuch zu verändern
 */
function updateShelfDetails($id, $ort, $name) {
    $stmt = getDBConnection()->prepare("UPDATE shelves SET ort = ?, name = ?, last_visit = last_visit WHERE id = ?");
    $stmt->bind_param("ssi", $ort, $name, $id);
    $success = $stmt->execute();
    $stmt->close();

    return $success;
}

/**
 * Löscht ein Regal
 */
function deleteShelf($id) {
    $stmt = getDBConnection()->prepare("DELETE FROM shelves WHERE id = ?");
    $stmt->bind_param("i", $id);
    $success = $stmt->execute();
    $stmt->close();

    return $success;
}

/**
 * Holt ein spezifisches Regal
 */
function getShelfById($id) {
    $stmt = getDBConnection()->prepare("SELECT id, ort, name, last_visit, images, created_at FROM shelves WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Holt alle Bilder für ein Regal
 */
function getShelfImages($shelf_id) {
    $stmt = getDBConnection()->prepare("SELECT id, shelf_id, image_path, rotation, created_at FROM shelf_images WHERE shelf_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $shelf_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $images = [];
    
    while ($row = $result->fetch_assoc()) {
        $images[] = $row;
    }
    
    $stmt->close();
    return $images;
}

/**
 * Fügt ein Bild für ein Regal hinzu
 */
function addShelfImage($shelf_id, $image_path) {
    // Stelle sicher, dass das Regal existiert
    $shelf = getShelfById($shelf_id);
    if (!$shelf) {
        return false;
    }
    
    $stmt = getDBConnection()->prepare("INSERT INTO shelf_images (shelf_id, image_path) VALUES (?, ?)");
    $stmt->bind_param("is", $shelf_id, $image_path);
    $success = $stmt->execute();
    $stmt->close();

    return $success;
}

/**
 * Löscht ein Bild eines Regals
 */
function deleteShelfImage($image_id) {
    $stmt = getDBConnection()->prepare("DELETE FROM shelf_images WHERE id = ?");
    $stmt->bind_param("i", $image_id);
    $success = $stmt->execute();
    $stmt->close();

    return $success;
}

/**
 * Löscht alle Bilder eines Regals
 */
function deleteShelfAllImages($shelf_id) {
    $stmt = getDBConnection()->prepare("DELETE FROM shelf_images WHERE shelf_id = ?");
    $stmt->bind_param("i", $shelf_id);
    $success = $stmt->execute();
    $stmt->close();

    return $success;
}

/**
 * Holt ein spezifisches Bild
 */
function getShelfImageById($image_id) {
    $stmt = getDBConnection()->prepare("SELECT id, shelf_id, image_path, rotation, created_at FROM shelf_images WHERE id = ?");
    $stmt->bind_param("i", $image_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Zählt die Bilder für ein Regal
 */
function countShelfImages($shelf_id) {
    $stmt = getDBConnection()->prepare("SELECT COUNT(*) as count FROM shelf_images WHERE shelf_id = ?");
    $stmt->bind_param("i", $shelf_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $result['count'] ?? 0;
}
?>

