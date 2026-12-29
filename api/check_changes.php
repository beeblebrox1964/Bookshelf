<?php
/**
 * API-Endpoint für die Änderungsprüfung im Browser
 * Liefert eine Prüfsumme für die Regalübersicht oder (mit shelf_id) für die Galerie eines Regals
 */

header('Content-Type: application/json');
header('Cache-Control: no-store');
session_start();
require_once __DIR__ . '/../common.php';

$mode_code = $_SESSION['mode_code'] ?? null;
if (!$mode_code || !getAccessMode($mode_code)) {
    echo json_encode(['success' => false, 'error' => 'Zugriff verweigert']);
    exit;
}
// Die Sitzung wird nicht mehr geschrieben; freigeben, damit parallele Anfragen nicht warten
session_write_close();

if (isset($_GET['shelf_id'])) {
    $shelf_id = filter_input(INPUT_GET, 'shelf_id', FILTER_VALIDATE_INT);
    if (!$shelf_id || $shelf_id < 1) {
        echo json_encode(['success' => false, 'error' => 'Ungültige Regal-ID']);
        exit;
    }
    $revision = getShelfRevision($shelf_id);
} else {
    $revision = getShelfOverviewRevision(getShelfOverview());
}

echo json_encode(['success' => true, 'revision' => $revision]);
