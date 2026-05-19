<?php
/**
 * API Endpoint: Create a new asset manually
 * Allows manual entry of asset details without requiring VM agent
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

    if (!$data) {
        throw new Exception('Invalid request data');
    }

    // Required field
    $hostname = trim($data['hostname'] ?? '');
    if (empty($hostname)) {
        throw new Exception('Hostname is required');
    }

    // Optional fields matching the assets table schema
    $manufacturer    = trim($data['manufacturer']   ?? '') ?: null;
    $model           = trim($data['model']          ?? '') ?: null;
    $cpu_name        = trim($data['cpu_name']       ?? '') ?: null;
    $speed           = !empty($data['speed'])        ? (int)$data['speed']   : null;
    $memory          = !empty($data['memory'])       ? (int)$data['memory']  : null;
    $operating_system= trim($data['operating_system']?? '') ?: null;
    $feature_release = trim($data['feature_release'] ?? '') ?: null;
    $build_number    = trim($data['build_number']   ?? '') ?: null;
    $bios_version    = trim($data['bios_version']   ?? '') ?: null;
    $service_tag     = trim($data['service_tag']    ?? '') ?: null;
    $asset_type_id   = !empty($data['asset_type_id'])   ? (int)$data['asset_type_id']   : null;
    $asset_status_id = !empty($data['asset_status_id']) ? (int)$data['asset_status_id'] : null;

    $conn = connectToDatabase();

    // Check if hostname already exists
    $checkStmt = $conn->prepare("SELECT id FROM assets WHERE hostname = ?");
    $checkStmt->execute([$hostname]);
    if ($checkStmt->fetch()) {
        throw new Exception('An asset with this hostname already exists');
    }

    $sql = "INSERT INTO assets
                (hostname, manufacturer, model, cpu_name, speed, memory,
                 operating_system, feature_release, build_number, bios_version,
                 service_tag, asset_type_id, asset_status_id, first_seen, last_seen)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $hostname, $manufacturer, $model, $cpu_name, $speed, $memory,
        $operating_system, $feature_release, $build_number, $bios_version,
        $service_tag, $asset_type_id, $asset_status_id
    ]);

    $newAssetId = $conn->lastInsertId();

    // Insert disk entries if provided
    $disks = $data['disks'] ?? [];
    if (!empty($disks) && is_array($disks)) {
        $diskSql = "INSERT INTO asset_disks
                        (asset_id, drive, label, file_system, size_bytes, free_bytes, used_percent, source)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'manual')";
        $diskStmt = $conn->prepare($diskSql);
        foreach ($disks as $disk) {
            $drive       = trim($disk['drive']       ?? '') ?: null;
            $label       = trim($disk['label']       ?? '') ?: null;
            $file_system = trim($disk['file_system'] ?? '') ?: null;
            $size_bytes  = !empty($disk['size_bytes']) ? (int)$disk['size_bytes'] : null;
            $free_bytes  = !empty($disk['free_bytes']) ? (int)$disk['free_bytes'] : null;

            // Calculate used_percent from size & free if not provided
            $used_percent = null;
            if (isset($disk['used_percent']) && $disk['used_percent'] !== '') {
                $used_percent = round((float)$disk['used_percent'], 1);
            } elseif ($size_bytes > 0 && $free_bytes !== null) {
                $used_percent = round((($size_bytes - $free_bytes) / $size_bytes) * 100, 1);
            }

            if (!$drive && !$size_bytes) continue; // skip empty rows

            $diskStmt->execute([$newAssetId, $drive, $label, $file_system, $size_bytes, $free_bytes, $used_percent]);
        }
    }

    // Log creation to asset_history
    $histSql = "INSERT INTO asset_history (asset_id, analyst_id, field_name, old_value, new_value, created_datetime)
                VALUES (?, ?, 'Created', NULL, 'Manual entry', UTC_TIMESTAMP())";
    $histStmt = $conn->prepare($histSql);
    $histStmt->execute([$newAssetId, $_SESSION['analyst_id']]);

    echo json_encode([
        'success'  => true,
        'asset_id' => $newAssetId,
        'message'  => 'Asset created successfully'
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>