<?php
/**
 * Regal-Detail-Seite
 * Zeigt ein einzelnes Regal mit Bildern und Verwaltungsfunktionen
 */

session_start();
require_once 'common.php';

// Mode-Code validieren
$mode_code = $_SESSION['mode_code'] ?? null;
if (!$mode_code) {
    die("Fehler: Kein gültiger Mode-Code angegeben.");
}

$access = getAccessMode($mode_code);
if (!$access) {
    die("Fehler: Ungültiger Mode-Code.");
}
$current_mode = $access['mode'];
$stmt = getDBConnection()->prepare("SELECT id FROM access_modes WHERE mode_id = ? AND is_active = TRUE");
$stmt->bind_param('s', $mode_code);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$user) {
    die("Fehler: Ungültiger Mode-Code.");
}
$user_id = (int)$user['id'];
if (empty($_SESSION['marks_csrf'])) {
    $_SESSION['marks_csrf'] = bin2hex(random_bytes(32));
}

// Regal-ID aus GET Parameter
$shelf_id = intval($_GET['id'] ?? 0);
if (!$shelf_id) {
    die("Fehler: Regal-ID erforderlich.");
}

// Hole Regal-Daten
$shelf = getShelfById($shelf_id);
if (!$shelf) {
    die("Fehler: Regal nicht gefunden.");
}

// Prüfsumme vor dem Laden der Daten bestimmen: eine Änderung dazwischen führt höchstens zu einem überflüssigen Hinweis
$revision = getShelfRevision($shelf_id);

// Hole Bilder für das Regal
$images = getShelfImages($shelf_id);
$image_count = countShelfImages($shelf_id);
$stmt = getDBConnection()->prepare("SELECT id, ocr_text FROM shelf_images WHERE shelf_id = ?");
$stmt->bind_param("i", $shelf_id);
$stmt->execute();
$ocr_result = $stmt->get_result();
$ocr_texts = [];
while ($row = $ocr_result->fetch_assoc()) {
    $ocr_texts[$row['id']] = $row['ocr_text'];
}
$stmt->close();

$stmt = getDBConnection()->prepare(
    "SELECT m.image_id, m.x, m.y, a.user_name, a.marker_color
     FROM image_marks m JOIN access_modes a ON a.id = m.user_id
     WHERE m.shelf_id = ? ORDER BY m.image_id, m.user_id, m.mark_no"
);
$stmt->bind_param("i", $shelf_id);
$stmt->execute();
$marks_result = $stmt->get_result();
$initial_marks = [];
while ($row = $marks_result->fetch_assoc()) {
    $initial_marks[(int)$row['image_id']][] = [
        'x' => (float)$row['x'],
        'y' => (float)$row['y'],
        'user_name' => $row['user_name'],
        'marker_color' => $row['marker_color'],
    ];
}
$stmt->close();

// Behandle File-Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    header('Content-Type: application/json');
    
    if ($current_mode !== 'edit' && $current_mode !== 'admin') {
        echo json_encode(['success' => false, 'error' => 'Zugriff verweigert']);
        exit;
    }
    
    $file = $_FILES['image'];
    
    if (!is_array($file['error'] ?? null) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'error' => 'Fehler beim Hochladen der Datei']);
        exit;
    }
    
    // Validiere Größe
    if ($file['size'] > MAX_FILE_SIZE) {
        echo json_encode(['success' => false, 'error' => 'Datei zu groß']);
        exit;
    }
    
    // Validiere Dateityp anhand des Dateiinhalts statt der Client-Angaben
    $image_info = @getimagesize($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $mime = $image_info['mime'] ?? '';
    if (!in_array($mime, ALLOWED_MIME_TYPES, true) || !isset($extensions[$mime])) {
        echo json_encode(['success' => false, 'error' => 'Dateityp nicht erlaubt']);
        exit;
    }
    
    // Eindeutiger Dateiname; time() allein kollidiert bei Uploads in derselben Sekunde
    $filename = 'shelf_' . $shelf_id . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extensions[$mime];
    $filepath = UPLOAD_DIR . $filename;
    
    // Verschiebe Datei
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        // Speichere in Datenbank (Aufnahmedatum aus EXIF, sonst aktuelle Zeit)
        if (addShelfImage($shelf_id, 'uploads/' . $filename, readImageTakenAt($filepath))) {
            echo json_encode(['success' => true, 'message' => 'Bild erfolgreich hochgeladen']);
        } else {
            unlink($filepath); // Lösche Datei bei DB-Fehler
            echo json_encode(['success' => false, 'error' => 'Fehler beim Speichern in Datenbank']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Fehler beim Hochladen der Datei']);
    }
    exit;
}

// Behandle AJAX-Requests für Bildverwaltung
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    $action = $_POST['action'];
    
    switch ($action) {
        case 'list_marks':
        case 'add_mark':
        case 'undo_mark':
        case 'remove_marks':
            $image_id = filter_var($_POST['image_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$image_id || $image_id < 1) {
                echo json_encode(['success' => false, 'error' => 'Ungültige Bild-ID']);
                exit;
            }
            if ($action !== 'list_marks') {
                if ($current_mode !== 'edit' && $current_mode !== 'admin') {
                    echo json_encode(['success' => false, 'error' => 'Zugriff verweigert']);
                    exit;
                }
                $csrf = $_POST['csrf'] ?? '';
                if (!is_string($csrf) || !hash_equals($_SESSION['marks_csrf'], $csrf)) {
                    echo json_encode(['success' => false, 'error' => 'Ungültige Sitzung']);
                    exit;
                }
            }

            $coordinates = [];
            $coordinate_names = $action === 'add_mark' ? ['x', 'y'] :
                ($action === 'remove_marks' ? ['x1', 'y1', 'x2', 'y2'] : []);
            foreach ($coordinate_names as $name) {
                $value = $_POST[$name] ?? null;
                if (!is_string($value) || !is_numeric($value) ||
                    !is_finite((float)$value) || (float)$value < 0 || (float)$value > 1) {
                    echo json_encode(['success' => false, 'error' => 'Ungültige Koordinaten']);
                    exit;
                }
                $coordinates[$name] = (float)$value;
            }
            if ($action === 'remove_marks' &&
                ($coordinates['x1'] > $coordinates['x2'] || $coordinates['y1'] > $coordinates['y2'])) {
                echo json_encode(['success' => false, 'error' => 'Ungültiger Bereich']);
                exit;
            }

            $db = getDBConnection();
            if ($action !== 'list_marks') {
                $db->begin_transaction();
            }
            try {
                $lock = $action === 'list_marks' ? '' : ' FOR UPDATE';
                $stmt = $db->prepare("SELECT rotation FROM shelf_images WHERE id = ? AND shelf_id = ?" . $lock);
                $stmt->bind_param('ii', $image_id, $shelf_id);
                $stmt->execute();
                $image = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$image) {
                    if ($action !== 'list_marks') $db->rollback();
                    echo json_encode(['success' => false, 'error' => 'Bild nicht gefunden']);
                    exit;
                }
                if ($action === 'add_mark' || $action === 'remove_marks') {
                    $expected_rotation = filter_var($_POST['rotation'] ?? null, FILTER_VALIDATE_INT);
                    if ($expected_rotation === false || $expected_rotation === null ||
                        (int)$image['rotation'] !== $expected_rotation) {
                        $db->rollback();
                        echo json_encode(['success' => false, 'error' => 'Das Bild wurde gedreht. Bitte neu laden.']);
                        exit;
                    }
                }

                if ($action === 'add_mark') {
                    $stmt = $db->prepare(
                        "INSERT INTO image_marks (shelf_id, image_id, user_id, mark_no, x, y)
                         SELECT ?, ?, ?, COALESCE(MAX(mark_no), 0) + 1, ?, ?
                         FROM image_marks WHERE shelf_id = ? AND image_id = ? AND user_id = ?"
                    );
                    $stmt->bind_param('iiiddiii', $shelf_id, $image_id, $user_id,
                        $coordinates['x'], $coordinates['y'], $shelf_id, $image_id, $user_id);
                    $stmt->execute();
                    $stmt->close();
                } elseif ($action === 'undo_mark') {
                    $stmt = $db->prepare(
                        "DELETE FROM image_marks WHERE shelf_id = ? AND image_id = ? AND user_id = ?
                         ORDER BY mark_no DESC LIMIT 1"
                    );
                    $stmt->bind_param('iii', $shelf_id, $image_id, $user_id);
                    $stmt->execute();
                    $stmt->close();
                } elseif ($action === 'remove_marks') {
                    $stmt = $db->prepare(
                        "DELETE FROM image_marks WHERE shelf_id = ? AND image_id = ? AND user_id = ?
                         AND x BETWEEN ? AND ? AND y BETWEEN ? AND ?"
                    );
                    $stmt->bind_param('iiidddd', $shelf_id, $image_id, $user_id,
                        $coordinates['x1'], $coordinates['x2'], $coordinates['y1'], $coordinates['y2']);
                    $stmt->execute();
                    $stmt->close();
                }

                $stmt = $db->prepare(
                    "SELECT m.x, m.y, a.user_name, a.marker_color
                     FROM image_marks m JOIN access_modes a ON a.id = m.user_id
                     WHERE m.shelf_id = ? AND m.image_id = ? ORDER BY m.user_id, m.mark_no"
                );
                $stmt->bind_param('ii', $shelf_id, $image_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $marks = [];
                while ($row = $result->fetch_assoc()) {
                    $marks[] = $row;
                }
                $stmt->close();
                if ($action !== 'list_marks') $db->commit();
                echo json_encode(['success' => true, 'marks' => $marks, 'rotation' => (int)$image['rotation']]);
            } catch (mysqli_sql_exception $e) {
                if ($action !== 'list_marks') $db->rollback();
                error_log('Image marks: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Markierungen konnten nicht verarbeitet werden']);
            }
            exit;

        case 'rotate_image':
            if ($current_mode !== 'edit' && $current_mode !== 'admin') {
                echo json_encode(['success' => false, 'error' => 'Zugriff verweigert']);
                exit;
            }
            
            $image_id = intval($_POST['image_id'] ?? 0);
            if (!$image_id) {
                echo json_encode(['success' => false, 'error' => 'Ungültige Bild-ID']);
                exit;
            }
            
            // Hole Bild-Info
            $image = getShelfImageById($image_id);
            if (!$image || (int)$image['shelf_id'] !== $shelf_id) {
                echo json_encode(['success' => false, 'error' => 'Bild nicht gefunden']);
                exit;
            }
            
            $direction = $_POST['direction'] ?? 'right';
            if ($direction !== 'left' && $direction !== 'right') {
                echo json_encode(['success' => false, 'error' => 'Ungültige Drehrichtung']);
                exit;
            }
            $delta = $direction === 'left' ? 270 : 90;
            $stmt = getDBConnection()->prepare(
                "UPDATE shelf_images SET rotation = MOD(rotation + ?, 360), ocr_text = NULL WHERE id = ? AND shelf_id = ?"
            );
            $stmt->bind_param("iii", $delta, $image_id, $shelf_id);
            $rotated = $stmt->execute() && $stmt->affected_rows === 1;
            $stmt->close();
            if ($rotated) {
                $updated_image = getShelfImageById($image_id);
                if ($updated_image) {
                    echo json_encode(['success' => true, 'rotation' => (int)$updated_image['rotation']]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Bild nicht gefunden']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Fehler beim Drehen']);
            }
            exit;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Unbekannte Aktion']);
            exit;
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($shelf['name']); ?> - Bookshelf</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
        }
        
        header h1 {
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        .shelf-info {
            font-size: 0.9em;
            opacity: 0.9;
        }
        
        .back-link {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .back-link:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        main {
            padding: 30px;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section h2 {
            color: #333;
            font-size: 1.5em;
            margin-bottom: 20px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        
        #message {
            margin-bottom: 20px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Upload Section */
        .upload-area {
            border: 2px dashed #667eea;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            background: #f8f9fa;
            transition: all 0.3s;
        }
        
        .upload-area.dragover {
            background: #e9ecef;
            border-color: #764ba2;
        }
        
        .upload-area p {
            color: #666;
            margin-bottom: 15px;
        }
        
        .file-input-wrapper {
            position: relative;
            display: inline-block;
            overflow: hidden;
        }
        
        .file-input-wrapper input[type="file"] {
            position: absolute;
            left: -9999px;
        }
        
        .upload-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        button {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            font-size: 1em;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        /* Image Gallery */
        .gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .gallery-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
        }
        
        .gallery-image {
            display: block;
            position: relative;
            width: 100%;
            aspect-ratio: 1 / 1;
            padding: 0;
            overflow: hidden;
            background: #f8f9fa;
        }

        .gallery-item img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        .thumb-marks {
            position: absolute;
            pointer-events: none;
        }

        .thumb-marks .image-mark {
            font-size: 14px;
        }

        .mark-count {
            font-size: 0.8em;
            color: #666;
        }

        .image-viewer {
            width: min(96vw, 1200px);
            height: 90vh;
            margin: auto;
            border: 0;
            border-radius: 8px;
            padding: 15px;
        }

        .image-viewer::backdrop {
            background: rgba(0, 0, 0, 0.8);
        }

        .viewer-layout {
            display: flex;
            gap: 15px;
            height: 100%;
        }

        .viewer-scroll {
            flex: 1;
            min-width: 0;
            overflow: auto;
            background: #222;
        }

        .viewer-frame {
            position: relative;
            margin: auto;
        }

        .viewer-frame img {
            position: absolute;
            top: 50%;
            left: 50%;
            max-width: none;
        }

        .marks-layer {
            position: absolute;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
        }

        .image-mark {
            position: absolute;
            transform: translate(-50%, -50%);
            font-size: 24px;
            font-weight: bold;
            line-height: 1;
            text-shadow: -1px -1px 2px #fff, 1px 1px 2px #fff;
        }

        .region-selection {
            position: absolute;
            border: 2px dashed white;
            background: rgba(255, 255, 255, 0.2);
            pointer-events: none;
        }

        .viewer-frame.marking {
            cursor: crosshair;
            touch-action: none;
        }

        .viewer-controls [aria-pressed="true"] {
            outline: 3px solid #333;
        }

        .marks-status {
            font-size: 0.85em;
            max-width: 180px;
            overflow-wrap: anywhere;
        }

        .viewer-controls {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .viewer-rotate,
        .viewer-nav {
            display: flex;
            gap: 10px;
        }

        .viewer-rotate button,
        .viewer-nav button {
            flex: 1;
        }
        
        .empty-message {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        .restricted-notice {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .image-info {
            padding: 10px;
            font-size: 0.85em;
            color: #666;
        }
        
        .image-date {
            font-size: 0.8em;
            color: #999;
        }

        .ocr-text {
            padding: 0 10px 10px;
            color: #444;
            font-size: 0.9em;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
        
        footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #666;
            border-top: 1px solid #e9ecef;
        }
        
        @media (max-width: 768px) {
            header h1 {
                font-size: 1.5em;
            }
            
            .upload-area {
                padding: 20px;
            }
            
            .gallery {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
            
            .upload-buttons {
                flex-direction: column;
            }
            
            button {
                width: 100%;
            }

            .viewer-layout {
                flex-direction: column;
            }

            .viewer-scroll {
                min-height: 0;
            }

            .viewer-controls {
                flex-direction: row;
                flex-wrap: wrap;
            }

            .viewer-controls button {
                width: auto;
                flex: 1;
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>📸 <?php echo htmlspecialchars($shelf['name']); ?></h1>
            <div class="shelf-info">
                <p><strong>📍 Standort:</strong> <?php echo htmlspecialchars($shelf['ort']); ?></p>
                <p><strong>🖼️ Bilder:</strong> <?php echo $image_count; ?></p>
            </div>
            <a href="index.php?mode_code=<?php echo urlencode($mode_code); ?>" class="back-link">← Zurück zur Übersicht</a>
        </header>

        <main>
            <div id="message"></div>
            
            <?php if ($current_mode === 'view'): ?>
                <div class="restricted-notice">
                    <strong>⚠️ Lesemodus:</strong> Sie können Bilder nur anschauen.
                </div>
            <?php endif; ?>
            
            <?php if ($current_mode === 'edit' || $current_mode === 'admin'): ?>
            <div class="section">
                <h2>➕ Bilder hinzufügen</h2>
                
                <div class="upload-area" id="uploadArea">
                    <p>📸 Ziehe Bilder hierher oder klicke zum Auswählen</p>
                    <p style="font-size: 0.9em; color: #999;">
                        Unterstützte Formate: JPG, PNG, GIF, WebP (Max. 10MB)
                    </p>
                    
                    <div class="upload-buttons">
                        <div class="file-input-wrapper">
                            <button type="button" class="btn-primary" onclick="document.getElementById('fileInput').click()">
                                📁 Datei auswählen
                            </button>
                            <input type="file" id="fileInput" accept="image/*" />
                        </div>
                        
                        <div class="file-input-wrapper">
                            <button type="button" class="btn-primary" onclick="document.getElementById('cameraInput').click()">
                                📷 Kamera
                            </button>
                            <input type="file" id="cameraInput" accept="image/*" capture="environment" />
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="section" id="galerie">
                <h2>🖼️ Galerie</h2>
                
                <?php if ($image_count > 0): ?>
                    <div class="gallery" id="gallery">
                        <?php foreach ($images as $image): ?>
                            <div class="gallery-item">
                                <button type="button" class="gallery-image" aria-label="Bild in voller Größe öffnen"
                                    data-image-id="<?php echo (int)$image['id']; ?>"
                                    data-rotation="<?php echo (int)$image['rotation']; ?>">
                                    <img src="<?php echo htmlspecialchars($image['image_path']); ?>" alt="Regal Bild"
                                        style="transform: rotate(<?php echo (int)$image['rotation']; ?>deg)">
                                    <span class="thumb-marks" aria-hidden="true"></span>
                                </button>
                                <div class="image-info">
                                    <div class="image-date">
                                        <?php echo date('d.m.Y H:i', strtotime($image['taken_at'])); ?>
                                    </div>
                                    <div class="mark-count"></div>
                                    <div class="ocr-text"><?php
                                        $ocr_text = $ocr_texts[$image['id']] ?? null;
                                        if ($ocr_text === null) {
                                            echo 'Texterkennung ausstehend';
                                        } elseif ($ocr_text === '') {
                                            echo 'Kein Text erkannt';
                                        } else {
                                            echo htmlspecialchars($ocr_text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                                        }
                                    ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-message">
                        📷 Keine Bilder vorhanden. Fügen Sie Ihre ersten Bilder hinzu!
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <footer>
            <p>&copy; 2026 Bookshelf - Regal: <?php echo htmlspecialchars($shelf['name']); ?></p>
        </footer>
    </div>

    <dialog id="imageViewer" class="image-viewer" aria-label="Bildansicht">
        <div class="viewer-layout">
            <div class="viewer-scroll" id="viewerScroll" tabindex="0" aria-label="Bildbereich">
                <div class="viewer-frame" id="viewerFrame">
                    <img id="viewerImage" alt="Regal Bild">
                    <div class="marks-layer" id="marksLayer" aria-hidden="true"></div>
                    <div class="region-selection" id="regionSelection" hidden></div>
                </div>
            </div>
            <div class="viewer-controls">
                <div class="viewer-nav">
                    <button type="button" class="btn-secondary" id="prevImage" aria-label="Vorheriges Bild">← Zurück</button>
                    <button type="button" class="btn-secondary" id="nextImage" aria-label="Nächstes Bild">Weiter →</button>
                </div>
                <div id="imagePosition" class="marks-status" role="status"></div>
                <button type="button" class="btn-secondary" id="zoomIn">Vergrößern +</button>
                <button type="button" class="btn-secondary" id="zoomOut">Verkleinern −</button>
                <?php if ($current_mode === 'edit' || $current_mode === 'admin'): ?>
                    <div class="viewer-rotate">
                        <button type="button" class="btn-primary rotate-image" data-direction="left" aria-label="Nach links drehen">↺ Links</button>
                        <button type="button" class="btn-primary rotate-image" data-direction="right" aria-label="Nach rechts drehen">↻ Rechts</button>
                    </div>
                    <button type="button" class="btn-secondary" id="markMode" aria-pressed="false">✕ Markieren</button>
                    <button type="button" class="btn-secondary" id="undoMark">Rückgängig</button>
                    <button type="button" class="btn-secondary" id="removeRegion" aria-pressed="false">RM Bereich</button>
                <?php endif; ?>
                <div id="marksStatus" class="marks-status" role="status"></div>
                <button type="button" class="btn-secondary" id="closeViewer">Schließen</button>
            </div>
        </div>
    </dialog>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="change-watcher.js"></script>
    <script>
        const shelf_id = <?php echo $shelf_id; ?>;
        const changeWatcher = createChangeWatcher({
            url: 'api/check_changes.php',
            shelfId: shelf_id,
            revision: <?php echo json_encode($revision); ?>,
            message: 'Dieses Regal wurde geändert (z. B. neue Bilder, Markierungen oder Drehungen).'
        });
        const mode = '<?php echo $current_mode; ?>';
        
        // Datei-Upload Handler
        function handleFileSelect(file) {
            if (!file) return;
            
            // Validiere Dateityp
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                showMessage('Dateityp nicht erlaubt', 'error');
                return;
            }
            
            // Validiere Größe (10MB)
            const maxSize = 10 * 1024 * 1024;
            if (file.size > maxSize) {
                showMessage('Datei zu groß (max. 10MB)', 'error');
                return;
            }
            
            uploadImage(file);
        }
        
        // Upload via AJAX; mehrere Uploads dürfen parallel laufen
        let pendingUploads = 0;
        let uploadedCount = 0;
        let failedCount = 0;
        let reloadTimer = null;

        function finishUpload(error) {
            pendingUploads--;
            if (error) {
                failedCount++;
                showMessage(error, 'error');
            }
            if (pendingUploads > 0) return;

            // Seite erst neu laden, wenn alle Uploads beendet sind, sonst bricht das Neuladen laufende ab
            if (uploadedCount > 0 && failedCount === 0) {
                showMessage(uploadedCount === 1 ? 'Bild erfolgreich hochgeladen' : uploadedCount + ' Bilder erfolgreich hochgeladen', 'success');
                reloadTimer = setTimeout(() => location.reload(), 1500);
            } else if (uploadedCount > 0) {
                showMessage(uploadedCount + ' hochgeladen, ' + failedCount + ' fehlgeschlagen. Seite neu laden, um die Galerie zu aktualisieren.', 'error');
            }
            uploadedCount = 0;
            failedCount = 0;
        }

        function uploadImage(file) {
            const formData = new FormData();
            formData.append('image', file);
            
            clearTimeout(reloadTimer);
            pendingUploads++;
            
            $.ajax({
                url: 'shelf.php?id=' + shelf_id,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        uploadedCount++;
                        finishUpload();
                    } else {
                        finishUpload(response.error || 'Fehler beim Upload');
                    }
                },
                error: function() {
                    finishUpload('Verbindungsfehler');
                }
            });
        }
        
        // Zeige Meldung
        function showMessage(message, type) {
            const messageDiv = $('#message');
            const alertClass = type === 'success' ? 'alert-success' : 'alert-error';
            messageDiv.html(`<div class="alert ${alertClass}">${escapeHtml(message)}</div>`);
            
            if (type === 'success') {
                setTimeout(() => messageDiv.empty(), 3000);
            }
        }
        
        // Escape HTML
        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }
        
        // File Input Handler
        $('#fileInput').on('change', function() {
            if (this.files.length > 0) {
                handleFileSelect(this.files[0]);
                this.value = '';
            }
        });
        
        $('#cameraInput').on('change', function() {
            if (this.files.length > 0) {
                handleFileSelect(this.files[0]);
                this.value = '';
            }
        });
        
        // Drag & Drop
        const uploadArea = $('#uploadArea');
        
        uploadArea.on('dragover', function(e) {
            e.preventDefault();
            $(this).addClass('dragover');
        });
        
        uploadArea.on('dragleave', function() {
            $(this).removeClass('dragover');
        });
        
        uploadArea.on('drop', function(e) {
            e.preventDefault();
            $(this).removeClass('dragover');
            
            if (e.originalEvent.dataTransfer.files.length > 0) {
                const file = e.originalEvent.dataTransfer.files[0];
                handleFileSelect(file);
            }
        });
        
        const viewer = document.getElementById('imageViewer');
        const viewerImage = document.getElementById('viewerImage');
        const viewerFrame = document.getElementById('viewerFrame');
        const viewerScroll = document.getElementById('viewerScroll');
        const marksLayer = document.getElementById('marksLayer');
        const regionSelection = document.getElementById('regionSelection');
        const marksStatus = document.getElementById('marksStatus');
        const marksCsrf = <?php echo json_encode($_SESSION['marks_csrf']); ?>;
        const marksByImage = <?php echo json_encode((object)$initial_marks, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        let selectedImage = null;
        let rotation = 0;
        let scale = 1;
        let marks = [];
        let markMode = '';
        let marksBusy = false;
        let marksReady = false;
        let regionStart = null;
        let markRequest = 0;

        function displayedPoint(x, y, rot = rotation) {
            if (rot === 90) return { x: 1 - y, y: x };
            if (rot === 180) return { x: 1 - x, y: 1 - y };
            if (rot === 270) return { x: y, y: 1 - x };
            return { x, y };
        }

        function createCross(mark, point) {
            const color = /^#[0-9a-f]{6}$/i.test(mark.marker_color) ? mark.marker_color : '#e74c3c';
            const cross = document.createElement('span');
            cross.className = 'image-mark';
            cross.style.left = (point.x * 100) + '%';
            cross.style.top = (point.y * 100) + '%';
            cross.style.color = color;
            cross.textContent = '✕';
            return cross;
        }

        function renderThumb(button) {
            const list = marksByImage[button.dataset.imageId] || [];
            button.closest('.gallery-item').querySelector('.mark-count').textContent = 'Markierungen: ' + list.length;
            const layer = button.querySelector('.thumb-marks');
            const img = button.querySelector('img');
            layer.replaceChildren();
            if (!img.naturalWidth || !img.naturalHeight) return;
            const rot = Number(button.dataset.rotation);
            const sideways = rot % 180 !== 0;
            const width = sideways ? img.naturalHeight : img.naturalWidth;
            const height = sideways ? img.naturalWidth : img.naturalHeight;
            const widthShare = Math.min(1, width / height);
            const heightShare = Math.min(1, height / width);
            layer.style.width = (widthShare * 100) + '%';
            layer.style.height = (heightShare * 100) + '%';
            layer.style.left = ((1 - widthShare) * 50) + '%';
            layer.style.top = ((1 - heightShare) * 50) + '%';
            list.forEach(function(mark) {
                layer.appendChild(createCross(mark, displayedPoint(Number(mark.x), Number(mark.y), rot)));
            });
        }

        function originalPoint(x, y) {
            if (rotation === 90) return { x: y, y: 1 - x };
            if (rotation === 180) return { x: 1 - x, y: 1 - y };
            if (rotation === 270) return { x: 1 - y, y: x };
            return { x, y };
        }

        function renderMarks() {
            marksLayer.replaceChildren();
            if (!marksReady) return;
            const users = new Map();
            marks.forEach(function(mark) {
                const point = displayedPoint(Number(mark.x), Number(mark.y));
                const color = /^#[0-9a-f]{6}$/i.test(mark.marker_color) ? mark.marker_color : '#e74c3c';
                marksLayer.appendChild(createCross(mark, point));
                users.set(mark.user_name + ' (' + color + ')', color);
            });
            marksStatus.replaceChildren();
            users.forEach(function(color, name) {
                const entry = document.createElement('div');
                entry.textContent = '✕ ' + name;
                entry.style.color = color;
                marksStatus.appendChild(entry);
            });
            if (!users.size) marksStatus.textContent = 'Keine Markierungen';
        }

        const galleryImages = Array.from(document.querySelectorAll('.gallery-image'));

        function updateMarkControls() {
            const index = galleryImages.indexOf(selectedImage);
            $('#prevImage').prop('disabled', marksBusy || index <= 0);
            $('#nextImage').prop('disabled', marksBusy || index < 0 || index >= galleryImages.length - 1);
            $('#imagePosition').text(index >= 0 ? 'Bild ' + (index + 1) + ' von ' + galleryImages.length : '');
            $('#markMode, #undoMark, #removeRegion').prop('disabled', marksBusy || !marksReady);
            $('.rotate-image').prop('disabled', marksBusy);
            $('#closeViewer').prop('disabled', marksBusy);
            $('#markMode').attr('aria-pressed', markMode === 'mark' ? 'true' : 'false');
            $('#removeRegion').attr('aria-pressed', markMode === 'region' ? 'true' : 'false');
            viewerFrame.classList.toggle('marking', !!markMode && !marksBusy && marksReady);
        }

        function requestMarks(action, data) {
            if (!selectedImage || marksBusy) return;
            const image = selectedImage;
            const requestId = ++markRequest;
            marksBusy = true;
            updateMarkControls();
            $.ajax({
                url: 'shelf.php?id=' + shelf_id,
                method: 'POST',
                dataType: 'json',
                data: Object.assign({
                    action: action,
                    image_id: image.dataset.imageId,
                    rotation: rotation,
                    csrf: marksCsrf
                }, data),
                success: function(response) {
                    if (requestId !== markRequest || selectedImage !== image) return;
                    if (!response.success || !Array.isArray(response.marks)) {
                        marksReady = false;
                        marksStatus.textContent = response.error || 'Fehler beim Laden der Markierungen';
                        return;
                    }
                    marks = response.marks;
                    marksByImage[image.dataset.imageId] = marks;
                    rotation = Number(response.rotation);
                    image.dataset.rotation = rotation;
                    image.querySelector('img').style.transform = `rotate(${rotation}deg)`;
                    renderThumb(image);
                    marksReady = true;
                    if (action !== 'list_marks') changeWatcher.sync();
                    renderViewer();
                    if (!viewerImage.naturalWidth) renderMarks();
                },
                error: function() {
                    if (requestId !== markRequest || selectedImage !== image) return;
                    marksReady = false;
                    marksStatus.textContent = 'Verbindungsfehler bei den Markierungen. Bild erneut öffnen.';
                },
                complete: function() {
                    if (requestId !== markRequest) return;
                    marksBusy = false;
                    updateMarkControls();
                }
            });
        }

        function pointerPoint(event) {
            const rect = viewerFrame.getBoundingClientRect();
            return {
                x: Math.max(0, Math.min(1, (event.clientX - rect.left) / rect.width)),
                y: Math.max(0, Math.min(1, (event.clientY - rect.top) / rect.height))
            };
        }

        function setMarkMode(next) {
            markMode = markMode === next ? '' : next;
            regionStart = null;
            regionSelection.hidden = true;
            updateMarkControls();
        }

        $('#markMode').on('click', function() { setMarkMode('mark'); });
        $('#removeRegion').on('click', function() { setMarkMode('region'); });
        $('#undoMark').on('click', function() { requestMarks('undo_mark', {}); });

        viewerFrame.addEventListener('pointerdown', function(event) {
            if (!markMode || marksBusy || !marksReady || event.button !== 0) return;
            event.preventDefault();
            const point = pointerPoint(event);
            if (markMode === 'mark') {
                requestMarks('add_mark', originalPoint(point.x, point.y));
            } else {
                regionStart = point;
                viewerFrame.setPointerCapture(event.pointerId);
            }
        });

        viewerFrame.addEventListener('pointermove', function(event) {
            if (!regionStart) return;
            const point = pointerPoint(event);
            regionSelection.hidden = false;
            regionSelection.style.left = (Math.min(regionStart.x, point.x) * 100) + '%';
            regionSelection.style.top = (Math.min(regionStart.y, point.y) * 100) + '%';
            regionSelection.style.width = (Math.abs(regionStart.x - point.x) * 100) + '%';
            regionSelection.style.height = (Math.abs(regionStart.y - point.y) * 100) + '%';
        });

        viewerFrame.addEventListener('pointerup', function(event) {
            if (!regionStart) return;
            const end = pointerPoint(event);
            const start = originalPoint(regionStart.x, regionStart.y);
            const finish = originalPoint(end.x, end.y);
            regionStart = null;
            regionSelection.hidden = true;
            if (Math.abs(start.x - finish.x) < 0.001 || Math.abs(start.y - finish.y) < 0.001) return;
            requestMarks('remove_marks', {
                x1: Math.min(start.x, finish.x),
                y1: Math.min(start.y, finish.y),
                x2: Math.max(start.x, finish.x),
                y2: Math.max(start.y, finish.y)
            });
        });

        viewerFrame.addEventListener('pointercancel', function() {
            regionStart = null;
            regionSelection.hidden = true;
        });

        function renderViewer() {
            if (!viewerImage.naturalWidth || !viewerImage.naturalHeight) return;
            const width = viewerImage.naturalWidth * scale;
            const height = viewerImage.naturalHeight * scale;
            const sideways = rotation % 180 !== 0;
            viewerFrame.style.width = (sideways ? height : width) + 'px';
            viewerFrame.style.height = (sideways ? width : height) + 'px';
            viewerImage.style.width = width + 'px';
            viewerImage.style.height = height + 'px';
            viewerImage.style.transform = `translate(-50%, -50%) rotate(${rotation}deg)`;
            renderMarks();
        }

        function openImage(button) {
            selectedImage = button;
            rotation = Number(button.dataset.rotation);
            marks = [];
            marksReady = false;
            markMode = '';
            marksStatus.textContent = 'Markierungen werden geladen...';
            marksLayer.replaceChildren();
            regionStart = null;
            regionSelection.hidden = true;
            viewerImage.onload = function() {
                const sideways = rotation % 180 !== 0;
                const width = sideways ? viewerImage.naturalHeight : viewerImage.naturalWidth;
                const height = sideways ? viewerImage.naturalWidth : viewerImage.naturalHeight;
                scale = Math.min(1, viewerScroll.clientWidth / width, viewerScroll.clientHeight / height);
                renderViewer();
            };
            viewerImage.onerror = function() {
                viewer.close();
                showMessage('Bild konnte nicht geladen werden', 'error');
            };
            if (!viewer.open) viewer.showModal();
            // Altes Bild entfernen, damit dessen Maße nicht für das neue verwendet werden
            viewerImage.removeAttribute('src');
            viewerImage.src = button.querySelector('img').src;
            requestMarks('list_marks', {});
        }

        $('.gallery-image').on('click', function() {
            openImage(this);
        });

        $('#prevImage').on('click', function() {
            const index = galleryImages.indexOf(selectedImage);
            if (!marksBusy && index > 0) openImage(galleryImages[index - 1]);
        });

        $('#nextImage').on('click', function() {
            const index = galleryImages.indexOf(selectedImage);
            if (!marksBusy && index >= 0 && index < galleryImages.length - 1) openImage(galleryImages[index + 1]);
        });

        $('#zoomIn').on('click', function() {
            scale = Math.min(scale * 1.25, 8);
            renderViewer();
        });

        $('#zoomOut').on('click', function() {
            scale = Math.max(scale / 1.25, 0.01);
            renderViewer();
        });

        $('#closeViewer').on('click', function() {
            if (!marksBusy) viewer.close();
        });

        viewer.addEventListener('cancel', function(event) {
            if (marksBusy) event.preventDefault();
        });

        viewer.addEventListener('close', function() {
            markRequest++;
            marksBusy = false;
            marksReady = false;
            selectedImage = null;
            regionStart = null;
            regionSelection.hidden = true;
            updateMarkControls();
        });

        $('.rotate-image').on('click', function() {
            if (marksBusy) return;
            const direction = this.dataset.direction;
            const image = selectedImage;
            marksBusy = true;
            regionStart = null;
            regionSelection.hidden = true;
            updateMarkControls();
            $.ajax({
                url: 'shelf.php?id=' + shelf_id,
                method: 'POST',
                data: {
                    action: 'rotate_image',
                    image_id: image.dataset.imageId,
                    direction: direction
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const updatedRotation = Number(response.rotation);
                        image.dataset.rotation = updatedRotation;
                        changeWatcher.sync();
                        image.querySelector('img').style.transform = `rotate(${updatedRotation}deg)`;
                        renderThumb(image);
                        image.closest('.gallery-item').querySelector('.ocr-text').textContent = 'Texterkennung ausstehend';
                        if (selectedImage === image) {
                            rotation = updatedRotation;
                            renderViewer();
                        }
                    } else {
                        alert(response.error || 'Fehler beim Drehen');
                    }
                },
                error: function() {
                    alert('Verbindungsfehler beim Drehen');
                },
                complete: function() {
                    marksBusy = false;
                    updateMarkControls();
                }
            });
        });

        document.querySelectorAll('.gallery-image').forEach(function(button) {
            const img = button.querySelector('img');
            renderThumb(button);
            img.addEventListener('load', function() { renderThumb(button); });
        });
    </script>
</body>
</html>
