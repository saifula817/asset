<?php
/**
 * API: Manage licence hostname assignment
 *
 * Actions:
 *   add    – insert a software_inventory_detail row (source='manual')
 *            after checking quantity quota
 *   remove – delete the software_inventory_detail row
 *            (only removes the detail row; does NOT delete the app record)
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

    $action     = $data['action']     ?? '';          // 'add' | 'remove'
    $licence_id = (int)($data['licence_id'] ?? 0);
    $host_id    = (int)($data['host_id']    ?? 0);

    if (!in_array($action, ['add', 'remove'])) throw new Exception('Invalid action');
    if (!$licence_id) throw new Exception('licence_id is required');
    if (!$host_id)    throw new Exception('host_id is required');

    $conn = connectToDatabase();

    // Load licence → get app_id & quantity
    $licStmt = $conn->prepare(
        "SELECT l.app_id, l.quantity
         FROM software_licences l WHERE l.id = ?"
    );
    $licStmt->execute([$licence_id]);
    $licence = $licStmt->fetch(PDO::FETCH_ASSOC);
    if (!$licence) throw new Exception('Licence not found');

    $app_id  = (int)$licence['app_id'];
    $qty     = $licence['quantity'] !== null ? (int)$licence['quantity'] : null;

    // Verify asset exists
    $assetStmt = $conn->prepare("SELECT id, hostname FROM assets WHERE id = ?");
    $assetStmt->execute([$host_id]);
    $asset = $assetStmt->fetch(PDO::FETCH_ASSOC);
    if (!$asset) throw new Exception('Asset not found');

    if ($action === 'add') {
        // ── Quota check ──────────────────────────────────────────────
        if ($qty !== null) {
            $usedStmt = $conn->prepare(
                "SELECT COUNT(*) FROM software_inventory_detail WHERE app_id = ?"
            );
            $usedStmt->execute([$app_id]);
            $used = (int)$usedStmt->fetchColumn();

            if ($used >= $qty) {
                throw new Exception(
                    "Licence quota reached ({$used}/{$qty}). " .
                    "Increase the quantity in the licence record to add more hostnames."
                );
            }
        }

        // ── Duplicate check ──────────────────────────────────────────
        $dupStmt = $conn->prepare(
            "SELECT id FROM software_inventory_detail
             WHERE host_id = ? AND app_id = ? LIMIT 1"
        );
        $dupStmt->execute([$host_id, $app_id]);
        if ($dupStmt->fetch()) {
            throw new Exception("This hostname already has this application installed.");
        }

        // ── Insert ───────────────────────────────────────────────────
        $insStmt = $conn->prepare(
            "INSERT INTO software_inventory_detail
                 (host_id, app_id, display_version, install_date,
                  system_component, created_at, last_seen, source)
             VALUES (?, ?, NULL, NULL, 0, UTC_TIMESTAMP(), UTC_TIMESTAMP(), 'manual')"
        );
        $insStmt->execute([$host_id, $app_id]);
        $detail_id = (int)$conn->lastInsertId();

        echo json_encode([
            'success'   => true,
            'action'    => 'add',
            'detail_id' => $detail_id,
            'hostname'  => $asset['hostname'],
        ]);

    } else { // remove
        $delStmt = $conn->prepare(
            "DELETE FROM software_inventory_detail
             WHERE host_id = ? AND app_id = ?"
        );
        $delStmt->execute([$host_id, $app_id]);

        if ($delStmt->rowCount() === 0) {
            throw new Exception('Installation record not found for this hostname.');
        }

        echo json_encode([
            'success'  => true,
            'action'   => 'remove',
            'hostname' => $asset['hostname'],
        ]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
