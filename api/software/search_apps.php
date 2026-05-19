<?php
/**
 * API: Search software applications for autocomplete
 * Returns app id, display_name, publisher, and most-recent version seen
 */
session_start();
require_once '../../config.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['analyst_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

try {
    $q    = trim($_GET['q'] ?? '');
    $conn = connectToDatabase();

    if (empty($q)) {
        // Return top 40 by name
        $stmt = $conn->prepare(
            "SELECT
                 a.id,
                 a.display_name,
                 a.publisher,
                 (SELECT d.display_version
                  FROM software_inventory_detail d
                  WHERE d.app_id = a.id AND d.display_version IS NOT NULL
                  ORDER BY d.last_seen DESC LIMIT 1
                 ) AS latest_version
             FROM software_inventory_apps a
             ORDER BY a.display_name ASC
             LIMIT 40"
        );
        $stmt->execute();
    } else {
        $stmt = $conn->prepare(
            "SELECT
                 a.id,
                 a.display_name,
                 a.publisher,
                 (SELECT d.display_version
                  FROM software_inventory_detail d
                  WHERE d.app_id = a.id AND d.display_version IS NOT NULL
                  ORDER BY d.last_seen DESC LIMIT 1
                 ) AS latest_version
             FROM software_inventory_apps a
             WHERE a.display_name LIKE ? OR a.publisher LIKE ?
             ORDER BY a.display_name ASC
             LIMIT 40"
        );
        $like = '%' . $q . '%';
        $stmt->execute([$like, $like]);
    }

    $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'apps' => $apps]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
