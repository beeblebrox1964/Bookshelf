<?php
/**
 * Token-authentifizierte Schnittstelle für den lokalen OCR-Worker.
 */
require_once __DIR__ . '/../config.php';

function ocrResponse($status, $data) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;
}

if (empty($_SERVER['HTTPS']) || strtolower($_SERVER['HTTPS']) === 'off') {
    ocrResponse(403, ['error' => 'HTTPS erforderlich']);
}

$token = getenv('BOOKSHELF_OCR_TOKEN');
$provided_token = $_SERVER['HTTP_X_OCR_TOKEN'] ?? '';
if (!is_string($token) || strlen($token) < 32) {
    ocrResponse(503, ['error' => 'OCR-Worker-Token ist nicht konfiguriert']);
}
if (!is_string($provided_token) || !hash_equals($token, $provided_token)) {
    ocrResponse(401, ['error' => 'Zugriff verweigert']);
}

$action = $_GET['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'pending') {
    $result = getDBConnection()->query("SELECT id, rotation FROM shelf_images WHERE ocr_text IS NULL ORDER BY id");
    $images = [];
    while ($row = $result->fetch_assoc()) {
        $images[] = ['id' => (int)$row['id'], 'rotation' => (int)$row['rotation']];
    }
    ocrResponse(200, ['images' => $images]);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'image') {
    $image_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $image = $image_id ? getShelfImageById($image_id) : null;
    if (!$image) {
        ocrResponse(404, ['error' => 'Bild nicht gefunden']);
    }
    $upload_dir = realpath(UPLOAD_DIR);
    $file_path = realpath(__DIR__ . '/../' . $image['image_path']);
    if ($upload_dir === false || $file_path === false ||
        strpos($file_path, $upload_dir . DIRECTORY_SEPARATOR) !== 0 ||
        !is_file($file_path) || !is_readable($file_path)) {
        ocrResponse(404, ['error' => 'Bilddatei nicht gefunden']);
    }
    header('Content-Type: application/octet-stream');
    header('Content-Length: ' . filesize($file_path));
    header('Cache-Control: no-store');
    readfile($file_path);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'result') {
    $body = file_get_contents('php://input', false, null, 0, 1048577);
    if ($body === false || strlen($body) > 1048576) {
        ocrResponse(413, ['error' => 'OCR-Ergebnis ist zu groß']);
    }
    $data = json_decode($body, true);
    if (!is_array($data) || !isset($data['id'], $data['rotation'], $data['text']) ||
        !is_int($data['id']) || $data['id'] <= 0 ||
        !is_int($data['rotation']) || !in_array($data['rotation'], [0, 90, 180, 270], true) ||
        !is_string($data['text'])) {
        ocrResponse(400, ['error' => 'Ungültiges OCR-Ergebnis']);
    }
    $stmt = getDBConnection()->prepare(
        "UPDATE shelf_images SET ocr_text = ? WHERE id = ? AND rotation = ? AND ocr_text IS NULL"
    );
    $stmt->bind_param('sii', $data['text'], $data['id'], $data['rotation']);
    $stmt->execute();
    $updated = $stmt->affected_rows === 1;
    $stmt->close();
    if (!$updated) {
        ocrResponse(409, ['error' => 'Bild wurde geändert, gelöscht oder bereits verarbeitet']);
    }
    ocrResponse(200, ['success' => true]);
}

ocrResponse(400, ['error' => 'Ungültige Aktion']);
