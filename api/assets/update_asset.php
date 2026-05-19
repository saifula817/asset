<?php
/**
 * API Endpoint: Update all editable fields of an asset (manual edit)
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

    $asset_id = (int)($data['asset_id'] ?? 0);
    if (!$asset_id) throw new Exception('Asset ID is required');

    // Required
    $hostname = trim($data['hostname'] ?? '');
    if (empty($hostname)) throw new Exception('Hostname is required');

    // Optional fields
    $fields = [
        'hostname'         => $hostname,
        'service_tag'      => trim($data['service_tag']      ?? '') ?: null,
        'manufacturer'     => trim($data['manufacturer']     ?? '') ?: null,
        'model'            => trim($data['model']            ?? '') ?: null,
        'cpu_name'         => trim($data['cpu_name']         ?? '') ?: null,
        'speed'            => !empty($data['speed'])         ? (int)$data['speed']   : null,
        'memory'           => !empty($data['memory'])        ? (int)$data['memory']  : null,
        'bios_version'     => trim($data['bios_version']     ?? '') ?: null,
        'operating_system' => trim($data['operating_system'] ?? '') ?: null,
        'feature_release'  => trim($data['feature_release']  ?? '') ?: null,
        'build_number'     => trim($data['build_number']     ?? '') ?: null,
        'asset_type_id'    => !empty($data['asset_type_id'])    ? (int)$data['asset_type_id']    : null,
        'asset_status_id'  => !empty($data['asset_status_id']) ? (int)$data['asset_status_id'] : null,
    ];

    $conn = connectToDatabase();

    // Check hostname uniqueness (exclude current asset)
    $chk = $conn->prepare("SELECT id FROM assets WHERE hostname = ? AND id != ?");
    $chk->execute([$hostname, $asset_id]);
    if ($chk->fetch()) throw new Exception('Another asset already uses this hostname');

    // Fetch old values for audit log
    $old = $conn->prepare("SELECT hostname, service_tag, manufacturer, model, cpu_name,
                                   speed, memory, bios_version, operating_system,
                                   feature_release, build_number, asset_type_id, asset_status_id
                            FROM assets WHERE id = ?");
    $old->execute([$asset_id]);
    $oldRow = $old->fetch(PDO::FETCH_ASSOC);
    if (!$oldRow) throw new Exception('Asset not found');

    // Build SET clause dynamically
    $setClauses = [];
    $params     = [];
    foreach ($fields as $col => $val) {
        $setClauses[] = "$col = ?";
        $params[]     = $val;
    }
    $params[] = $asset_id;

    $sql = "UPDATE assets SET " . implode(', ', $setClauses) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    // Resolve type/status names for audit log
    $typeName   = static function($conn, $table, $id) {
        if (!$id) return null;
        $s = $conn->prepare("SELECT name FROM $table WHERE id = ?");
        $s->execute([$id]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ? $r['name'] : (string)$id;
    };

    // Human-readable label map
    $labels = [
        'hostname'         => 'Hostname',
        'service_tag'      => 'Service Tag',
        'manufacturer'     => 'Manufacturer',
        'model'            => 'Model',
        'cpu_name'         => 'CPU',
        'speed'            => 'CPU Speed',
        'memory'           => 'Memory',
        'bios_version'     => 'BIOS Version',
        'operating_system' => 'Operating System',
        'feature_release'  => 'Feature Release',
        'build_number'     => 'Build Number',
        'asset_type_id'    => 'Type',
        'asset_status_id'  => 'Status',
    ];

    $histSql = "INSERT INTO asset_history
                    (asset_id, analyst_id, field_name, old_value, new_value, created_datetime)
                VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP())";
    $histStmt = $conn->prepare($histSql);

    foreach ($fields as $col => $newVal) {
        $oldVal = $oldRow[$col] ?? null;

        // Normalise for comparison
        $oldComp = ($oldVal === null || $oldVal === '') ? null : $oldVal;
        $newComp = ($newVal === null || $newVal === '') ? null : $newVal;

        if ((string)$oldComp === (string)$newComp) continue; // no change

        // Resolve ID → name for type/status
        if ($col === 'asset_type_id') {
            $oldDisplay = $typeName($conn, 'asset_types', $oldVal);
            $newDisplay = $typeName($conn, 'asset_types', $newVal);
        } elseif ($col === 'asset_status_id') {
            $oldDisplay = $typeName($conn, 'asset_status_types', $oldVal);
            $newDisplay = $typeName($conn, 'asset_status_types', $newVal);
        } else {
            $oldDisplay = $oldVal;
            $newDisplay = $newVal;
        }

        $histStmt->execute([
            $asset_id,
            $_SESSION['analyst_id'],
            $labels[$col] ?? $col,
            $oldDisplay,
            $newDisplay
        ]);
    }

    // Handle disk updates — delete only manually-entered disks, then re-insert
    if (isset($data['disks']) && is_array($data['disks'])) {
        $conn->prepare("DELETE FROM asset_disks WHERE asset_id = ? AND source = 'manual'")->execute([$asset_id]);

        $diskSql = "INSERT INTO asset_disks
                        (asset_id, drive, label, file_system, size_bytes, free_bytes, used_percent, source)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'manual')";
        $diskStmt = $conn->prepare($diskSql);
        foreach ($data['disks'] as $disk) {
            $drive       = trim($disk['drive']       ?? '') ?: null;
            $label       = trim($disk['label']       ?? '') ?: null;
            $file_system = trim($disk['file_system'] ?? '') ?: null;
            $size_bytes  = !empty($disk['size_bytes']) ? (int)$disk['size_bytes'] : null;
            $free_bytes  = !empty($disk['free_bytes']) ? (int)$disk['free_bytes'] : null;

            $used_percent = null;
            if (isset($disk['used_percent']) && $disk['used_percent'] !== '') {
                $used_percent = round((float)$disk['used_percent'], 1);
            } elseif ($size_bytes > 0 && $free_bytes !== null) {
                $used_percent = round((($size_bytes - $free_bytes) / $size_bytes) * 100, 1);
            }

            if (!$drive && !$size_bytes) continue;
            $diskStmt->execute([$asset_id, $drive, $label, $file_system, $size_bytes, $free_bytes, $used_percent]);
        }

        // Log storage change
        $histStmt->execute([$asset_id, $_SESSION['analyst_id'], 'Storage', null, count($data['disks']) . ' disk(s) updated']);
    }

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>