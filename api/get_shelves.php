<?php
/**
 * API-Endpoint für Regal-Daten
 * Gibt JSON mit allen Regalen zurück
 */

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../common.php';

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

// Hole alle Regale mit Bildanzahl, neuestem Bild und Markierungen
$shelves = getShelfOverview();

echo json_encode([
    'success' => true,
    'shelves' => $shelves,
    'count' => count($shelves),
    'revision' => getShelfOverviewRevision($shelves)
]);
?>
