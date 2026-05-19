<?php
/**
 * API Endpoint: Search assets by hostname (for software manual entry autocomplete)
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
    $search = trim($_GET['q'] ?? '');
    $conn   = connectToDatabase();

    if (empty($search)) {
        // Return first 30 assets ordered alphabetically
        $stmt = $conn->prepare(
            "SELECT id, hostname FROM assets
             ORDER BY hostname ASC LIMIT 30"
        );
        $stmt->execute();
    } else {
        $stmt = $conn->prepare(
            "SELECT id, hostname FROM assets
             WHERE hostname LIKE ?
             ORDER BY hostname ASC LIMIT 30"
        );
        $stmt->execute(['%' . $search . '%']);
    }

    $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'assets' => $assets]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
