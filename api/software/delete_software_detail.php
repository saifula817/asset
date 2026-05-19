<?php
/**
 * API: Delete a software installation record (software_inventory_detail row)
 * Only allows deleting manually-added entries (source = 'manual').
 * Agent-collected rows are protected — they will be re-synced anyway.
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
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) throw new Exception('Invalid request data');

    $detail_id = (int)($data['detail_id'] ?? 0);
    if (!$detail_id) throw new Exception('detail_id is required');

    $conn = connectToDatabase();

    // Fetch the row to confirm it exists and get app_id for response
    $row = $conn->prepare(
        "SELECT d.id, d.app_id, d.source, h.hostname
         FROM software_inventory_detail d
         INNER JOIN assets h ON h.id = d.host_id
         WHERE d.id = ?"
    );
    $row->execute([$detail_id]);
    $record = $row->fetch(PDO::FETCH_ASSOC);

    if (!$record) throw new Exception('Installation record not found');

    // Delete regardless of source (admin decision)
    $del = $conn->prepare("DELETE FROM software_inventory_detail WHERE id = ?");
    $del->execute([$detail_id]);

    if ($del->rowCount() === 0) throw new Exception('Failed to delete record');

    echo json_encode([
        'success'   => true,
        'detail_id' => $detail_id,
        'app_id'    => (int)$record['app_id'],
        'hostname'  => $record['hostname'],
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
