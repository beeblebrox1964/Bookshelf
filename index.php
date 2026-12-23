<?php
/**
 * Hauptdatei der Bookshelf-Anwendung
 * Verwaltet den Zugriff auf Regale mit mode_code-basiertem Authentifizierungssystem
 */

session_start();
require_once 'common.php';

// Puffert die HTML-Ausgabe, damit AJAX-Handler in den Modus-Dateien sie vor
// dem JSON-Response verwerfen können (sonst: "Headers already sent" + kaputtes JSON).
ob_start();

// Mode-Code (40-stellige Zufallszahl) aus GET oder SESSION auslesen
$mode_code = $_GET['mode_code'] ?? $_SESSION['mode_code'] ?? null;

if (!$mode_code) {
    die("Fehler: Kein gültiger Mode-Code angegeben."); 
}

// Mode-Code validieren: bestimmt den Zugriffsmodus
$access = getAccessMode($mode_code);
if (!$access) {
    die("Fehler: Ungültiger Mode-Code.");
}
$current_mode = $access['mode'];
$_SESSION['mode_code'] = $mode_code;

// Behandle AJAX-Requests für Aktionen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    ob_clean(); // Verwerfe gepufferte HTML
    header('Content-Type: application/json');
    
    $action = $_POST['action'];
    
    switch ($action) {
        case 'add_shelf':
            if ($current_mode !== 'edit' && $current_mode !== 'admin') {
                echo json_encode(['success' => false, 'error' => 'Zugriff verweigert']);
                exit;
            }
            
            $ort = trim($_POST['ort'] ?? '');
            $name = trim($_POST['name'] ?? '');
            
            if (!$ort || !$name) {
                echo json_encode(['success' => false, 'error' => 'Ort und Name sind erforderlich']);
                exit;
            }
            
            if (addShelf($ort, $name)) {
                echo json_encode(['success' => true, 'message' => 'Regal erfolgreich hinzugefügt']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Fehler beim Hinzufügen des Regals']);
            }
            exit;
            
        case 'update_shelf':
            if ($current_mode !== 'edit' && $current_mode !== 'admin') {
                echo json_encode(['success' => false, 'error' => 'Zugriff verweigert']);
                exit;
            }

            $id = intval($_POST['id'] ?? 0);
            $ort = trim($_POST['ort'] ?? '');
            $name = trim($_POST['name'] ?? '');

            if (!$id || !getShelfById($id)) {
                echo json_encode(['success' => false, 'error' => 'Regal nicht gefunden']);
                exit;
            }
            if ($ort === '' || $name === '') {
                echo json_encode(['success' => false, 'error' => 'Ort und Name sind erforderlich']);
                exit;
            }
            // Zeichenzahl ohne mbstring prüfen; ungültiges UTF-8 liefert false
            if (!preg_match('/^.{1,255}$/su', $ort) || !preg_match('/^.{1,255}$/su', $name)) {
                echo json_encode(['success' => false, 'error' => 'Ort und Name müssen gültiger Text mit höchstens 255 Zeichen sein']);
                exit;
            }

            if (updateShelfDetails($id, $ort, $name)) {
                echo json_encode(['success' => true, 'message' => 'Regal erfolgreich geändert']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Fehler beim Ändern des Regals']);
            }
            exit;

        case 'delete_shelf':
            if ($current_mode !== 'admin') {
                echo json_encode(['success' => false, 'error' => 'Zugriff verweigert']);
                exit;
            }
            
            $id = intval($_POST['id'] ?? 0);
            
            if (!$id) {
                echo json_encode(['success' => false, 'error' => 'Ungültige Regal-ID']);
                exit;
            }
            
            if (deleteShelf($id)) {
                echo json_encode(['success' => true, 'message' => 'Regal erfolgreich gelöscht']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Fehler beim Löschen des Regals']);
            }
            exit;

        case 'delete_image':
            if ($current_mode !== 'edit' && $current_mode !== 'admin') {
                echo json_encode(['success' => false, 'error' => 'Zugriff verweigert']);
                exit;
            }

            $shelf_id = intval($_POST['shelf_id'] ?? 0);
            $image_id = intval($_POST['image_id'] ?? 0);
            $image = $image_id ? getShelfImageById($image_id) : null;
            if (!$shelf_id || !$image || (int)$image['shelf_id'] !== $shelf_id) {
                echo json_encode(['success' => false, 'error' => 'Bild nicht gefunden']);
                exit;
            }

            $file_path = __DIR__ . '/' . $image['image_path'];
            if (file_exists($file_path) && !unlink($file_path)) {
                echo json_encode(['success' => false, 'error' => 'Bilddatei konnte nicht gelöscht werden']);
                exit;
            }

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
    <title>Bookshelf - Regale verwalten</title>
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
            max-width: 1200px;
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
            text-align: center;
        }
        
        header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .mode-info {
            font-size: 0.9em;
            opacity: 0.9;
        }
        
        main {
            padding: 30px;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section h2 {
            color: #333;
            font-size: 1.8em;
            margin-bottom: 20px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        
        input[type="text"],
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
            font-size: 1em;
        }
        
        input[type="text"]:focus,
        textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .button-group {
            display: flex;
            gap: 10px;
        }
        
        button {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 1em;
            cursor: pointer;
            transition: all 0.3s ease;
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
            transform: translateY(-2px);
        }
        
        .shelves-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .shelf-card {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        
        .shelf-card:hover {
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transform: translateY(-3px);
        }
        
        .shelf-card h3 {
            color: #333;
            margin-bottom: 10px;
            font-size: 1.3em;
        }
        
        .shelf-card p {
            color: #666;
            margin-bottom: 8px;
            font-size: 0.95em;
        }
        
        .shelf-card .meta {
            font-size: 0.85em;
            color: #999;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e9ecef;
        }
        
        .shelf-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .shelf-actions button,
        .shelf-actions a {
            flex: 1;
            padding: 8px;
            font-size: 0.9em;
        }
        
        .shelf-actions a.btn-primary {
            background: #667eea;
            color: white;
            border-radius: 5px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .shelf-actions a.btn-primary:hover {
            background: #5568d3;
        }
        
        .empty-message {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .image-management {
            width: min(90vw, 600px);
            max-height: 85vh;
            margin: auto;
            border: 0;
            border-radius: 8px;
            padding: 20px;
        }

        .image-management::backdrop {
            background: rgba(0, 0, 0, 0.7);
        }

        .image-management h2 {
            margin-bottom: 15px;
        }

        .image-management-list {
            list-style: none;
            margin: 15px 0;
        }

        .image-management-list li {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .management-thumbnail {
            width: 64px;
            height: 64px;
            flex: 0 0 64px;
            overflow: hidden;
            background: #f8f9fa;
        }

        .management-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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
        
        .restricted-notice {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #666;
            border-top: 1px solid #e9ecef;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>📚 Bookshelf</h1>
            <p class="mode-info">Modus: <strong><?php echo ucfirst($current_mode); ?></strong></p>
        </header>

        <main>
            <div id="message"></div>
            
            <?php if ($current_mode === 'view'): ?>
                <div class="restricted-notice">
                    <strong>⚠️ Lesemodus:</strong> Sie haben nur Lesezugriff auf die Regale.
                </div>
            <?php endif; ?>
            
            <?php if ($current_mode === 'edit' || $current_mode === 'admin'): ?>
            <div class="section">
                <h2>➕ Neues Regal hinzufügen</h2>
                <form id="addShelfForm">
                    <div class="form-group">
                        <label for="ort">Standort:</label>
                        <input type="text" id="ort" name="ort" placeholder="z.B. Wohnzimmer, Schlafzimmer..." required>
                    </div>
                    <div class="form-group">
                        <label for="name">Regalname:</label>
                        <input type="text" id="name" name="name" placeholder="z.B. Klassiker, Science Fiction..." required>
                    </div>
                    <div class="button-group">
                        <button type="submit" class="btn-primary">Regal hinzufügen</button>
                    </div>
                </form>
            </div>
            <?php endif; ?>
            
            <div class="section">
                <h2>📖 Regale</h2>
                <div id="shelvesList" class="shelves-grid">
                    <div class="empty-message">Laden...</div>
                </div>
            </div>
        </main>

        <footer>
            <p>&copy; 2026 Bookshelf - Alle Regale im Überblick</p>
        </footer>
    </div>

    <?php if ($current_mode === 'edit' || $current_mode === 'admin'): ?>
    <dialog id="imageManagement" class="image-management" aria-labelledby="imageManagementTitle">
        <h2 id="imageManagementTitle">Bilder löschen</h2>
        <div id="imageManagementMessage" role="status"></div>
        <ul id="imageManagementList" class="image-management-list"></ul>
        <button type="button" class="btn-primary" id="closeImageManagement">Schließen</button>
    </dialog>
    <dialog id="editShelf" class="image-management" aria-labelledby="editShelfTitle">
        <h2 id="editShelfTitle">Regal bearbeiten</h2>
        <form id="editShelfForm">
            <div id="editShelfMessage" role="status"></div>
            <div class="form-group">
                <label for="editOrt">Standort:</label>
                <input type="text" id="editOrt" maxlength="255" required>
            </div>
            <div class="form-group">
                <label for="editName">Regalname:</label>
                <input type="text" id="editName" maxlength="255" required>
            </div>
            <div class="button-group">
                <button type="submit" class="btn-primary">Speichern</button>
                <button type="button" class="btn-primary" id="cancelEditShelf">Abbrechen</button>
            </div>
        </form>
    </dialog>
    <?php endif; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Lade die Liste der Regale
        let shelvesById = {};
        function loadShelves() {
            $.ajax({
                url: 'api/get_shelves.php',
                method: 'GET',
                dataType: 'json',
                success: function(data) {
                    if (data.success) {
                        displayShelves(data.shelves);
                    } else {
                        showMessage('Fehler beim Laden der Regale', 'error');
                    }
                },
                error: function() {
                    showMessage('Verbindungsfehler', 'error');
                }
            });
        }

        // Zeige Regale an
        function displayShelves(shelves) {
            const container = $('#shelvesList');
            container.empty();
            shelvesById = {};
            
            if (shelves.length === 0) {
                container.html('<div class="empty-message">Keine Regale vorhanden. Fügen Sie ein Regal hinzu!</div>');
                return;
            }
            
            shelves.forEach(shelf => {
                shelvesById[shelf.id] = shelf;
                const mode_code = new URLSearchParams(window.location.search).get('mode_code') || '<?php echo htmlspecialchars($mode_code ?? ''); ?>';
                const card = `
                    <div class="shelf-card">
                        <h3>${escapeHtml(shelf.name)}</h3>
                        <p><strong>📍 Standort:</strong> ${escapeHtml(shelf.ort)}</p>
                        <div class="meta">
                            <p><strong>Erstellt:</strong> ${formatDate(shelf.created_at)}</p>
                            <p><strong>Letzter Besuch:</strong> ${formatDate(shelf.last_visit)}</p>
                        </div>
                        ${getActionButtons(shelf.id, mode_code)}
                    </div>
                `;
                container.append(card);
            });
            
            attachDeleteHandlers();
        }

        // Hole Action-Buttons basierend auf Modus
        function getActionButtons(shelfId, modeCode) {
            const mode = '<?php echo $current_mode; ?>';
            
            let buttons = `
                <div class="shelf-actions">
                    <a href="shelf.php?id=${shelfId}&mode_code=${encodeURIComponent(modeCode)}" class="btn-primary" style="text-decoration: none; display: block; text-align: center;">
                        📸 Bilder verwalten
                    </a>
            `;
            
            if (mode === 'admin') {
                buttons += `
                    <button class="btn-danger delete-shelf" data-id="${shelfId}">🗑️ Löschen</button>
                `;
            }

            if (mode === 'edit' || mode === 'admin') {
                buttons += `
                    <button type="button" class="btn-primary edit-shelf" data-id="${shelfId}">✏️ Bearbeiten</button>
                    <button type="button" class="btn-danger manage-images" data-id="${shelfId}">🗑️ Bilder löschen</button>
                `;
            }
            
            buttons += `
                </div>
            `;
            
            return buttons;
        }

        const imageManagement = document.getElementById('imageManagement');
        let managedShelfId = null;

        $(document).on('click', '.manage-images', function() {
            managedShelfId = $(this).data('id');
            $('#imageManagementTitle').text('Bilder löschen: ' + $(this).closest('.shelf-card').find('h3').text());
            imageManagement.showModal();
            loadManagedImages(managedShelfId);
        });

        function loadManagedImages(shelfId) {
            const message = $('#imageManagementMessage');
            const list = $('#imageManagementList').empty();
            message.text('Bilder werden geladen...');
            $.ajax({
                url: 'api/get_shelf_images.php',
                data: { shelf_id: shelfId },
                dataType: 'json',
                success: function(response) {
                    if (managedShelfId !== shelfId) return;
                    if (!response.success) {
                        message.text(response.error || 'Fehler beim Laden der Bilder');
                        return;
                    }
                    message.text(response.images.length ? '' : 'Keine Bilder vorhanden.');
                    response.images.forEach(function(image, index) {
                        const item = $('<li>');
                        const thumbnail = $('<span class="management-thumbnail">').appendTo(item);
                        $('<img alt="">').attr('src', image.image_path)
                            .css('transform', 'rotate(' + Number(image.rotation) + 'deg)').appendTo(thumbnail);
                        $('<span>').text('Bild ' + (index + 1) + ' · ' + formatDate(image.created_at)).appendTo(item);
                        $('<button type="button" class="btn-danger">Löschen</button>')
                            .attr('aria-label', 'Bild ' + (index + 1) + ' vom ' + formatDate(image.created_at) + ' löschen')
                            .on('click', function() {
                                deleteManagedImage(shelfId, image.id, this);
                            }).appendTo(item);
                        list.append(item);
                    });
                },
                error: function() {
                    if (managedShelfId === shelfId) message.text('Verbindungsfehler beim Laden der Bilder');
                }
            });
        }

        function deleteManagedImage(shelfId, imageId, button) {
            if (!confirm('Möchten Sie dieses Bild wirklich löschen?')) return;
            button.disabled = true;
            $.ajax({
                url: 'index.php',
                method: 'POST',
                data: { action: 'delete_image', shelf_id: shelfId, image_id: imageId },
                dataType: 'json',
                success: function(response) {
                    if (managedShelfId !== shelfId) return;
                    if (response.success) {
                        loadManagedImages(shelfId);
                    } else {
                        $('#imageManagementMessage').text(response.error || 'Fehler beim Löschen');
                        button.disabled = false;
                    }
                },
                error: function() {
                    if (managedShelfId === shelfId) {
                        $('#imageManagementMessage').text('Verbindungsfehler beim Löschen');
                        button.disabled = false;
                    }
                }
            });
        }

        const editShelf = document.getElementById('editShelf');
        let editedShelfId = null;

        $(document).on('click', '.edit-shelf', function() {
            const shelf = shelvesById[$(this).data('id')];
            if (!shelf) return;
            editedShelfId = shelf.id;
            $('#editOrt').val(shelf.ort);
            $('#editName').val(shelf.name);
            $('#editShelfMessage').empty();
            editShelf.showModal();
        });

        $('#cancelEditShelf').on('click', function() {
            editShelf.close();
        });

        $('#editShelfForm').on('submit', function(e) {
            e.preventDefault();
            const form = $(this);
            const submit = form.find('[type="submit"]').prop('disabled', true);
            $.ajax({
                url: 'index.php',
                method: 'POST',
                data: {
                    action: 'update_shelf',
                    id: editedShelfId,
                    ort: $('#editOrt').val(),
                    name: $('#editName').val()
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        editShelf.close();
                        showMessage('Regal geändert', 'success');
                        loadShelves();
                    } else {
                        $('#editShelfMessage').text(response.error || 'Fehler beim Ändern');
                    }
                },
                error: function() {
                    $('#editShelfMessage').text('Verbindungsfehler');
                },
                complete: function() {
                    submit.prop('disabled', false);
                }
            });
        });

        $('#closeImageManagement').on('click', function() {
            imageManagement.close();
        });

        // Lösche Regal
        function attachDeleteHandlers() {
            $('.delete-shelf').off('click').on('click', function() {
                const id = $(this).data('id');
                
                if (!confirm('Möchten Sie dieses Regal wirklich löschen?')) {
                    return;
                }
                
                $.ajax({
                    url: 'index.php',
                    method: 'POST',
                    data: {
                        action: 'delete_shelf',
                        id: id
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showMessage('Regal gelöscht', 'success');
                            loadShelves();
                        } else {
                            showMessage(response.error || 'Fehler beim Löschen', 'error');
                        }
                    },
                    error: function() {
                        showMessage('Verbindungsfehler', 'error');
                    }
                });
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

        // Formatiere Datum
        function formatDate(dateString) {
            if (!dateString) return 'Unbekannt';
            const date = new Date(dateString);
            return date.toLocaleDateString('de-DE') + ' ' + date.toLocaleTimeString('de-DE', { hour: '2-digit', minute: '2-digit' });
        }

        // Formulare-Handler
        $('#addShelfForm').on('submit', function(e) {
            e.preventDefault();
            
            const ort = $('#ort').val();
            const name = $('#name').val();
            
            $.ajax({
                url: 'index.php',
                method: 'POST',
                data: {
                    action: 'add_shelf',
                    ort: ort,
                    name: name
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showMessage('Regal erfolgreich hinzugefügt', 'success');
                        $('#addShelfForm')[0].reset();
                        loadShelves();
                    } else {
                        showMessage(response.error || 'Fehler beim Hinzufügen', 'error');
                    }
                },
                error: function() {
                    showMessage('Verbindungsfehler', 'error');
                }
            });
        });

        // Beim Laden der Seite: Regale laden
        $(document).ready(function() {
            loadShelves();
        });
    </script>
</body>
</html>
