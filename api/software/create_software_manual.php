<?php
/**
 * API Endpoint: Manually add a software installation record
 *
 * Inserts into software_inventory_apps (if app doesn't exist yet)
 * then inserts/updates software_inventory_detail for the chosen host.
 * source = 'manual' so it's distinguishable from agent-collected data.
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

    // ── Required fields ──────────────────────────────────────────────
    $host_id      = (int)($data['host_id'] ?? 0);
    $display_name = trim($data['display_name'] ?? '');

    if (!$host_id)          throw new Exception('Host (asset) is required');
    if (empty($display_name)) throw new Exception('Application name is required');

    // ── Optional fields ───────────────────────────────────────────────
    $publisher        = trim($data['publisher']        ?? '') ?: null;
    $display_version  = trim($data['display_version']  ?? '') ?: null;
    $install_date     = trim($data['install_date']     ?? '') ?: null;
    $system_component = isset($data['system_component']) && $data['system_component'] ? 1 : 0;

    $conn = connectToDatabase();

    // Verify asset exists
    $assetCheck = $conn->prepare("SELECT id FROM assets WHERE id = ?");
    $assetCheck->execute([$host_id]);
    if (!$assetCheck->fetch()) throw new Exception('Asset not found');

    // ── Upsert into software_inventory_apps ───────────────────────────
    // If caller already has an app_id (selected from autocomplete), use it directly
    $provided_app_id = !empty($data['app_id']) ? (int)$data['app_id'] : null;

    if ($provided_app_id) {
        // Verify it exists
        $chkApp = $conn->prepare("SELECT id FROM software_inventory_apps WHERE id = ?");
        $chkApp->execute([$provided_app_id]);
        if (!$chkApp->fetch()) {
            throw new Exception('Selected application not found in database');
        }
        $app_id = $provided_app_id;
    } else {
        // Look for existing app with same name + publisher (NULL-safe)
        if ($publisher !== null) {
            $appStmt = $conn->prepare(
                "SELECT id FROM software_inventory_apps
                 WHERE display_name = ? AND publisher = ?
                 LIMIT 1"
            );
            $appStmt->execute([$display_name, $publisher]);
        } else {
            $appStmt = $conn->prepare(
                "SELECT id FROM software_inventory_apps
                 WHERE display_name = ? AND publisher IS NULL
                 LIMIT 1"
            );
            $appStmt->execute([$display_name]);
        }
        $appRow = $appStmt->fetch(PDO::FETCH_ASSOC);

        if ($appRow) {
            $app_id = (int)$appRow['id'];
        } else {
            $insApp = $conn->prepare(
                "INSERT INTO software_inventory_apps (display_name, publisher, first_detected)
                 VALUES (?, ?, UTC_TIMESTAMP())"
            );
            $insApp->execute([$display_name, $publisher]);
            $app_id = (int)$conn->lastInsertId();
        }
    }

    // ── Check for duplicate (same host + app) ────────────────────────
    $dupCheck = $conn->prepare(
        "SELECT id FROM software_inventory_detail
         WHERE host_id = ? AND app_id = ? LIMIT 1"
    );
    $dupCheck->execute([$host_id, $app_id]);
    $existing = $dupCheck->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // Update existing record instead of inserting
        $upd = $conn->prepare(
            "UPDATE software_inventory_detail
             SET display_version  = ?,
                 install_date     = ?,
                 system_component = ?,
                 last_seen        = UTC_TIMESTAMP(),
                 source           = 'manual'
             WHERE id = ?"
        );
        $upd->execute([$display_version, $install_date, $system_component, $existing['id']]);
        $detail_id = $existing['id'];
        $action    = 'updated';
    } else {
        $ins = $conn->prepare(
            "INSERT INTO software_inventory_detail
                 (host_id, app_id, display_version, install_date,
                  system_component, created_at, last_seen, source)
             VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP(), 'manual')"
        );
        $ins->execute([$host_id, $app_id, $display_version, $install_date, $system_component]);
        $detail_id = (int)$conn->lastInsertId();
        $action    = 'created';
    }

    echo json_encode([
        'success'   => true,
        'app_id'    => $app_id,
        'detail_id' => $detail_id,
        'action'    => $action,
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>