<?php
/**
 * API-Endpoint für Regal-Bilder
 * Gibt JSON mit allen Bildern für ein Regal zurück
 */

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config.php';

// Validiere Mode-Code aus Session
$mode_code = $_SESSION['mode_code'] ?? null;
if (!$mode_code) {
    echo json_encode([
        'success' => false,
        'error' => 'Zugriff verweigert. Mode-Code erforderlich.'
    ]);
    exit;
}

// Validiere Zugriff
$access = getAccessMode($mode_code);
if (!$access) {
    echo json_encode([
        'success' => false,
        'error' => 'Ungültiger Mode-Code'
    ]);
    exit;
}

// GET Parameter prüfen
$shelf_id = intval($_GET['shelf_id'] ?? 0);
if (!$shelf_id) {
    echo json_encode([
        'success' => false,
        'error' => 'shelf_id erforderlich'
    ]);
    exit;
}

// Hole alle Bilder für das Regal
$images = getShelfImages($shelf_id);
$count = countShelfImages($shelf_id);

echo json_encode([
    'success' => true,
    'shelf_id' => $shelf_id,
    'images' => $images,
    'count' => $count
]);
?>
