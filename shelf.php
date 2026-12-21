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

// Hole Bilder für das Regal
$images = getShelfImages($shelf_id);
$image_count = countShelfImages($shelf_id);

// Behandle File-Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    header('Content-Type: application/json');
    
    $file = $_FILES['image'];
    
    // Validiere Dateityp
    if (!in_array($file['type'], ALLOWED_MIME_TYPES)) {
        echo json_encode(['success' => false, 'error' => 'Dateityp nicht erlaubt']);
        exit;
    }
    
    // Validiere Größe
    if ($file['size'] > MAX_FILE_SIZE) {
        echo json_encode(['success' => false, 'error' => 'Datei zu groß']);
        exit;
    }
    
    // Generiere eindeutigen Dateinamen
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'shelf_' . $shelf_id . '_' . time() . '.' . $ext;
    $filepath = UPLOAD_DIR . $filename;
    
    // Verschiebe Datei
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        // Speichere in Datenbank
        if (addShelfImage($shelf_id, 'uploads/' . $filename)) {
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
        case 'delete_image':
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
            if (!$image || $image['shelf_id'] !== $shelf_id) {
                echo json_encode(['success' => false, 'error' => 'Bild nicht gefunden']);
                exit;
            }
            
            // Lösche Datei
            $file_path = __DIR__ . '/' . $image['image_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            
            // Lösche aus Datenbank
            if (deleteShelfImage($image_id)) {
                echo json_encode(['success' => true, 'message' => 'Bild erfolgreich gelöscht']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Fehler beim Löschen']);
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
        
        .gallery-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            display: block;
        }
        
        .gallery-item .actions {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .gallery-item:hover .actions {
            opacity: 1;
        }
        
        .gallery-item .actions button {
            padding: 8px 12px;
            font-size: 0.9em;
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
            
            <div class="section">
                <h2>🖼️ Galerie</h2>
                
                <?php if ($image_count > 0): ?>
                    <div class="gallery" id="gallery">
                        <?php foreach ($images as $image): ?>
                            <div class="gallery-item">
                                <img src="<?php echo htmlspecialchars($image['image_path']); ?>" alt="Regal Bild">
                                <div class="image-info">
                                    <div class="image-date">
                                        <?php echo date('d.m.Y H:i', strtotime($image['created_at'])); ?>
                                    </div>
                                </div>
                                <?php if ($current_mode === 'edit' || $current_mode === 'admin'): ?>
                                    <div class="actions">
                                        <button class="btn-danger delete-image" data-image-id="<?php echo $image['id']; ?>">
                                            🗑️ Löschen
                                        </button>
                                    </div>
                                <?php endif; ?>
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const shelf_id = <?php echo $shelf_id; ?>;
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
        
        // Upload via AJAX
        function uploadImage(file) {
            const formData = new FormData();
            formData.append('image', file);
            
            $.ajax({
                url: 'shelf.php?id=' + shelf_id,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        showMessage('Bild erfolgreich hochgeladen', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showMessage(response.error || 'Fehler beim Upload', 'error');
                    }
                },
                error: function() {
                    showMessage('Verbindungsfehler', 'error');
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
        
        // Delete Image Handler
        $(document).on('click', '.delete-image', function() {
            const imageId = $(this).data('image-id');
            
            if (!confirm('Möchten Sie dieses Bild wirklich löschen?')) {
                return;
            }
            
            $.ajax({
                url: 'shelf.php?id=' + shelf_id,
                method: 'POST',
                data: {
                    action: 'delete_image',
                    image_id: imageId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showMessage('Bild gelöscht', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showMessage(response.error || 'Fehler beim Löschen', 'error');
                    }
                },
                error: function() {
                    showMessage('Verbindungsfehler', 'error');
                }
            });
        });
    </script>
</body>
</html>
