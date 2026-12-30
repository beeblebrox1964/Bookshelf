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

    $stmt = getDBConnection()->prepare("SELECT mode_name, flag_mark, flag_shelf_admin, flag_shelf_image, flag_rotate FROM access_modes WHERE mode_id = ? AND is_active = TRUE");
    $stmt->bind_param("s", $mode_code);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return null;
    }

    // 'normal' ist ein Alias für den schreibgeschützten Modus 'view'
    $mode = $row['mode_name'] === 'normal' ? 'view' : $row['mode_name'];

    return [
        'akname' => 'bookshelf',
        'mode' => $mode,
        'flag_mark' => (bool)$row['flag_mark'],
        'flag_shelf_admin' => (bool)$row['flag_shelf_admin'],
        'flag_shelf_image' => (bool)$row['flag_shelf_image'],
        'flag_rotate' => (bool)$row['flag_rotate'],
    ];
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
 * Holt den aktiven Zugang zu einem Mode-Code.
 */
function getAccessAccount($mode_code) {
    $stmt = getDBConnection()->prepare("SELECT id, mode_name FROM access_modes WHERE mode_id = ? AND is_active = TRUE");
    $stmt->bind_param("s", $mode_code);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * Holt alle Benutzerzugänge einschließlich inaktiver Zugänge.
 */
function getAllAccessAccounts() {
    $result = getDBConnection()->query("SELECT id, mode_id, mode_name, user_name, marker_color, flag_mark, flag_shelf_admin, flag_shelf_image, flag_rotate, is_active FROM access_modes ORDER BY user_name, id");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function addAccessAccount($mode_code, $mode_name, $user_name, $marker_color, $is_active, $flag_mark, $flag_shelf_admin, $flag_shelf_image, $flag_rotate) {
    $stmt = getDBConnection()->prepare("INSERT INTO access_modes (mode_id, mode_name, user_name, marker_color, is_active, flag_mark, flag_shelf_admin, flag_shelf_image, flag_rotate) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssiiiii", $mode_code, $mode_name, $user_name, $marker_color, $is_active, $flag_mark, $flag_shelf_admin, $flag_shelf_image, $flag_rotate);
    $success = $stmt->execute();
    $stmt->close();
    return $success;
}

function updateAccessAccount($id, $mode_name, $user_name, $marker_color, $is_active, $flag_mark, $flag_shelf_admin, $flag_shelf_image, $flag_rotate) {
    $stmt = getDBConnection()->prepare("UPDATE access_modes SET mode_name = ?, user_name = ?, marker_color = ?, is_active = ?, flag_mark = ?, flag_shelf_admin = ?, flag_shelf_image = ?, flag_rotate = ? WHERE id = ?");
    $stmt->bind_param("sssiiiiii", $mode_name, $user_name, $marker_color, $is_active, $flag_mark, $flag_shelf_admin, $flag_shelf_image, $flag_rotate, $id);
    $success = $stmt->execute();
    $stmt->close();
    return $success;
}

function deleteAccessAccount($id) {
    $stmt = getDBConnection()->prepare("DELETE FROM access_modes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $deleted = $stmt->affected_rows === 1;
    $stmt->close();
    return $deleted;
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
 * Holt alle Regale mit Anzahl Bilder, Datum des neuesten Bildes und Anzahl Markierungen.
 * Sortiert nach dem neuesten Bild (zuerst), Regale ohne Bilder danach nach Name.
 */
function getShelfOverview() {
    $stmt = getDBConnection()->prepare(
        "SELECT s.id, s.ort, s.name,
                COUNT(i.id) AS image_count,
                MAX(i.created_at) AS latest_image,
                TIMESTAMPDIFF(SECOND, MAX(i.created_at), NOW()) AS latest_image_age,
                (SELECT COUNT(*) FROM image_marks m WHERE m.shelf_id = s.id) AS mark_count
         FROM shelves s
         LEFT JOIN shelf_images i ON i.shelf_id = s.id
         GROUP BY s.id, s.ort, s.name
         ORDER BY (MAX(i.created_at) IS NULL), MAX(i.created_at) DESC, s.name ASC"
    );
    $stmt->execute();
    $result = $stmt->get_result();
    $shelves = [];

    while ($row = $result->fetch_assoc()) {
        $row['image_count'] = (int)$row['image_count'];
        $row['mark_count'] = (int)$row['mark_count'];
        $row['latest_image_age'] = $row['latest_image_age'] === null ? null : (int)$row['latest_image_age'];
        $shelves[] = $row;
    }

    $stmt->close();
    return $shelves;
}

/**
 * Prüfsumme der Regalübersicht; das Alter des neuesten Bildes wächst ständig und zählt nicht als Änderung
 */
function getShelfOverviewRevision($shelves) {
    foreach ($shelves as &$shelf) {
        unset($shelf['latest_image_age']);
    }
    unset($shelf);

    return calculateRevision($shelves);
}

/**
 * Berechnet eine Prüfsumme über Daten, um Änderungen zu erkennen
 */
function calculateRevision($data) {
    return md5(json_encode($data));
}

/**
 * Prüfsumme über alles, was die Galerie eines Regals anzeigt (Regal, Bilder, Markierungen, OCR-Text)
 * @return string 'deleted', wenn das Regal nicht mehr existiert
 */
function getShelfRevision($shelf_id) {
    $db = getDBConnection();

    $stmt = $db->prepare("SELECT ort, name FROM shelves WHERE id = ?");
    $stmt->bind_param("i", $shelf_id);
    $stmt->execute();
    $shelf = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$shelf) {
        return 'deleted';
    }

    $stmt = $db->prepare("SELECT id, image_path, rotation, COALESCE(taken_at, created_at) AS taken_at, MD5(ocr_text) AS ocr FROM shelf_images WHERE shelf_id = ? ORDER BY id");
    $stmt->bind_param("i", $shelf_id);
    $stmt->execute();
    $images = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $stmt = $db->prepare("SELECT image_id, user_id, mark_no, x, y FROM image_marks WHERE shelf_id = ? ORDER BY image_id, user_id, mark_no");
    $stmt->bind_param("i", $shelf_id);
    $stmt->execute();
    $marks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return calculateRevision([$shelf, $images, $marks]);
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
 * Holt alle Bilder für ein Regal in Aufnahmereihenfolge (ältestes zuerst)
 */
function getShelfImages($shelf_id) {
    $stmt = getDBConnection()->prepare("SELECT id, shelf_id, image_path, rotation, created_at, COALESCE(taken_at, created_at) AS taken_at FROM shelf_images WHERE shelf_id = ? ORDER BY COALESCE(shelf_images.taken_at, shelf_images.created_at) ASC, id ASC");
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
 * Liest das Aufnahmedatum aus den EXIF-Daten einer Bilddatei
 * @return string|null Datum als 'Y-m-d H:i:s' oder null, wenn nicht ermittelbar
 */
function readImageTakenAt($file_path) {
    if (!function_exists('exif_read_data') || !is_readable($file_path)) {
        return null;
    }

    $exif = @exif_read_data($file_path);
    if (!is_array($exif)) {
        return null;
    }

    foreach (['DateTimeOriginal', 'DateTimeDigitized', 'DateTime'] as $key) {
        $value = $exif[$key] ?? null;
        if (!is_string($value)) {
            continue;
        }
        $date = DateTime::createFromFormat('!Y:m:d H:i:s', trim($value));
        $errors = DateTime::getLastErrors();
        $valid = $date && (!$errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
        if ($valid && (int)$date->format('Y') >= 1990 && $date->getTimestamp() <= time() + 86400) {
            return $date->format('Y-m-d H:i:s');
        }
    }

    return null;
}

/**
 * Trägt das Aufnahmedatum für Bilder nach, die noch keines haben (EXIF, sonst Upload-Zeit)
 * @return array|null ['processed' => int, 'remaining' => int] oder null ohne EXIF-Unterstützung
 */
function backfillImageTakenAt($limit = 200) {
    if (!function_exists('exif_read_data')) {
        return null;
    }

    $db = getDBConnection();
    $limit = max(1, (int)$limit);
    $result = $db->query("SELECT id, image_path FROM shelf_images WHERE taken_at IS NULL ORDER BY id LIMIT " . $limit);
    $rows = $result->fetch_all(MYSQLI_ASSOC);

    $upload_dir = realpath(UPLOAD_DIR);
    $stmt = $db->prepare("UPDATE shelf_images SET taken_at = COALESCE(?, created_at) WHERE id = ? AND taken_at IS NULL");
    foreach ($rows as $row) {
        $file_path = realpath(__DIR__ . '/' . $row['image_path']);
        $inside = $upload_dir !== false && $file_path !== false
            && strpos($file_path, $upload_dir . DIRECTORY_SEPARATOR) === 0;
        $taken_at = $inside ? readImageTakenAt($file_path) : null;
        $image_id = (int)$row['id'];
        $stmt->bind_param("si", $taken_at, $image_id);
        $stmt->execute();
    }
    $stmt->close();

    $remaining = (int)$db->query("SELECT COUNT(*) FROM shelf_images WHERE taken_at IS NULL")->fetch_row()[0];
    return ['processed' => count($rows), 'remaining' => $remaining];
}

/**
 * Fügt ein Bild für ein Regal hinzu
 * @param string|null $taken_at Aufnahmedatum ('Y-m-d H:i:s'); ohne Angabe gilt die aktuelle Zeit
 */
function addShelfImage($shelf_id, $image_path, $taken_at = null) {
    // Stelle sicher, dass das Regal existiert
    $shelf = getShelfById($shelf_id);
    if (!$shelf) {
        return false;
    }
    
    $stmt = getDBConnection()->prepare("INSERT INTO shelf_images (shelf_id, image_path, taken_at) VALUES (?, ?, COALESCE(?, NOW()))");
    $stmt->bind_param("iss", $shelf_id, $image_path, $taken_at);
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

