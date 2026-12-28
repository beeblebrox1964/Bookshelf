<?php
/**
 * Regale anlegen und löschen
 */

session_start();
require_once 'common.php';

$mode_code = $_GET['mode_code'] ?? $_SESSION['mode_code'] ?? null;
if (!$mode_code) {
    die("Fehler: Kein gültiger Mode-Code angegeben.");
}

$access = getAccessMode($mode_code);
if (!$access) {
    die("Fehler: Ungültiger Mode-Code.");
}
$current_mode = $access['mode'];
$_SESSION['mode_code'] = $mode_code;

if ($current_mode !== 'edit' && $current_mode !== 'admin') {
    http_response_code(403);
    die("Fehler: Zugriff verweigert.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    switch ($_POST['action']) {
        case 'add_shelf':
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

        case 'backfill_taken_at':
            if ($current_mode !== 'admin') {
                echo json_encode(['success' => false, 'error' => 'Zugriff verweigert']);
                exit;
            }

            $progress = backfillImageTakenAt(200);
            if ($progress === null) {
                echo json_encode(['success' => false, 'error' => 'Die PHP-Erweiterung exif ist auf dem Server nicht verfügbar']);
            } else {
                echo json_encode(['success' => true] + $progress);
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
    <title>Regale pflegen - Bookshelf</title>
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

        .back-link {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            border-radius: 5px;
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

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }

        input[type="text"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
            font-size: 1em;
        }

        input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        button {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 1em;
            cursor: pointer;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .shelf-table-wrapper {
            overflow-x: auto;
        }

        .shelf-table {
            width: 100%;
            border-collapse: collapse;
        }

        .shelf-table th,
        .shelf-table td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }

        .shelf-table th {
            color: #555;
            background: #f8f9fa;
        }

        .shelf-table th.number,
        .shelf-table td.number {
            text-align: right;
        }

        .shelf-table button {
            padding: 6px 10px;
            font-size: 0.85em;
        }

        .empty-message {
            text-align: center;
            padding: 40px;
            color: #999;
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
            <h1>🛠️ Regale pflegen</h1>
            <a href="index.php?mode_code=<?php echo urlencode($mode_code); ?>" class="back-link">← Zurück zur Übersicht</a>
        </header>

        <main>
            <div id="message" role="status"></div>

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
                    <button type="submit" class="btn-primary">Regal hinzufügen</button>
                </form>
            </div>

            <div class="section">
                <h2>📖 Vorhandene Regale</h2>
                <div id="shelvesList" class="shelf-table-wrapper">
                    <div class="empty-message">Laden...</div>
                </div>
            </div>

            <?php if ($current_mode === 'admin'): ?>
            <div class="section">
                <h2>🕒 Aufnahmedatum nachtragen</h2>
                <p style="margin-bottom: 15px; color: #555;">
                    Liest bei vorhandenen Bildern ohne Aufnahmedatum das Datum aus den Bilddaten (EXIF).
                    Ohne EXIF-Datum gilt das Upload-Datum. Neue Uploads werden automatisch erfasst.
                </p>
                <button type="button" class="btn-primary" id="backfillTakenAt">Aufnahmedatum nachtragen</button>
            </div>
            <?php endif; ?>
        </main>

        <footer>
            <p>&copy; 2026 Bookshelf - Regale pflegen</p>
        </footer>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const mode = '<?php echo $current_mode; ?>';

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

        function displayShelves(shelves) {
            const container = $('#shelvesList');
            if (shelves.length === 0) {
                container.html('<div class="empty-message">Keine Regale vorhanden.</div>');
                return;
            }

            let rows = '';
            shelves.forEach(shelf => {
                rows += `
                    <tr>
                        <td>${escapeHtml(shelf.name)}</td>
                        <td>${escapeHtml(shelf.ort)}</td>
                        <td class="number">${shelf.image_count}</td>
                        ${mode === 'admin' ? `<td><button type="button" class="btn-danger delete-shelf" data-id="${shelf.id}" data-name="${escapeHtml(shelf.name)}">🗑️ Regal löschen</button></td>` : ''}
                    </tr>
                `;
            });

            container.html(`
                <table class="shelf-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Standort</th>
                            <th class="number">Fotos</th>
                            ${mode === 'admin' ? '<th>Aktion</th>' : ''}
                        </tr>
                    </thead>
                    <tbody>${rows}</tbody>
                </table>
            `);
        }

        $(document).on('click', '.delete-shelf', function() {
            const id = $(this).data('id');
            const name = $(this).attr('data-name');

            if (!confirm('Möchten Sie das Regal "' + name + '" mit allen Bildern wirklich löschen?')) {
                return;
            }

            $.ajax({
                url: 'pflege_shelft.php',
                method: 'POST',
                data: { action: 'delete_shelf', id: id },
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

        $('#addShelfForm').on('submit', function(e) {
            e.preventDefault();

            $.ajax({
                url: 'pflege_shelft.php',
                method: 'POST',
                data: {
                    action: 'add_shelf',
                    ort: $('#ort').val(),
                    name: $('#name').val()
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

        function showMessage(message, type) {
            const messageDiv = $('#message');
            const alertClass = type === 'success' ? 'alert-success' : 'alert-error';
            messageDiv.html(`<div class="alert ${alertClass}">${escapeHtml(message)}</div>`);

            if (type === 'success') {
                setTimeout(() => messageDiv.empty(), 3000);
            }
        }

        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return String(text).replace(/[&<>"']/g, m => map[m]);
        }

        $('#backfillTakenAt').on('click', function() {
            const button = $(this).prop('disabled', true);
            let total = 0;

            function step() {
                $.ajax({
                    url: 'pflege_shelft.php',
                    method: 'POST',
                    data: { action: 'backfill_taken_at' },
                    dataType: 'json',
                    success: function(response) {
                        if (!response.success) {
                            showMessage(response.error || 'Fehler beim Nachtragen', 'error');
                            button.prop('disabled', false);
                            return;
                        }
                        total += response.processed;
                        if (response.remaining > 0 && response.processed > 0) {
                            showMessage(total + ' Bilder bearbeitet, ' + response.remaining + ' verbleibend...', 'success');
                            step();
                        } else {
                            showMessage(total + ' Bilder bearbeitet', 'success');
                            button.prop('disabled', false);
                        }
                    },
                    error: function() {
                        showMessage('Verbindungsfehler', 'error');
                        button.prop('disabled', false);
                    }
                });
            }

            step();
        });

        $(document).ready(loadShelves);
    </script>
</body>
</html>
