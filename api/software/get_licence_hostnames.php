<?php
/**
 * API: Get licence hostname usage info
 *
 * Returns:
 *  - list of assets (hostnames) that have this app installed (software_inventory_detail)
 *  - total quantity from the licence record
 *  - used count
 */
session_start();
require_once '../../config.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['analyst_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$licence_id = (int)($_GET['licence_id'] ?? 0);
if (!$licence_id) {
    echo json_encode(['success' => false, 'error' => 'licence_id is required']);
    exit;
}

try {
    $conn = connectToDatabase();

    // Get licence info (app_id + quantity)
    $licStmt = $conn->prepare(
        "SELECT l.id, l.app_id, l.quantity, a.display_name AS app_name, a.publisher
         FROM software_licences l
         INNER JOIN software_inventory_apps a ON a.id = l.app_id
         WHERE l.id = ?"
    );
    $licStmt->execute([$licence_id]);
    $licence = $licStmt->fetch(PDO::FETCH_ASSOC);

    if (!$licence) {
        echo json_encode(['success' => false, 'error' => 'Licence not found']);
        exit;
    }

    $app_id  = (int)$licence['app_id'];

    // All assets that have this app installed
    $detailStmt = $conn->prepare(
        "SELECT
             d.id        AS detail_id,
             a.id        AS host_id,
             a.hostname,
             d.display_version,
             d.install_date,
             DATE_FORMAT(d.last_seen, '%Y-%m-%d') AS last_seen,
             d.source
         FROM software_inventory_detail d
         INNER JOIN assets a ON a.id = d.host_id
         WHERE d.app_id = ?
         ORDER BY a.hostname ASC"
    );
    $detailStmt->execute([$app_id]);
    $hostnames = $detailStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'      => true,
        'licence_id'   => $licence_id,
        'app_id'       => $app_id,
        'app_name'     => $licence['app_name'],
        'publisher'    => $licence['publisher'],
        'quantity'     => $licence['quantity'],   // null = unlimited
        'used'         => count($hostnames),
        'hostnames'    => $hostnames,
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
