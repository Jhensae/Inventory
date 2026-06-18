<?php
session_start();
require_once __DIR__ . '/../Includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

function send_json($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit();
}

function read_json_body() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function column_exists(mysqli $conn, string $table, string $column): bool {
    $tableName = $conn->real_escape_string($table);
    $columnName = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `{$tableName}` LIKE '{$columnName}'");
    if (!$result) {
        return false;
    }

    return $result->num_rows > 0;
}

function ensure_column(mysqli $conn, string $table, string $column, string $definition): void {
    if (column_exists($conn, $table, $column)) {
        return;
    }

    if (!$conn->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}")) {
        send_json(['success' => false, 'message' => "Could not add {$column} column to {$table} table."], 500);
    }
}

function ensure_raw_materials_table(mysqli $conn): void {
    $sql = "CREATE TABLE IF NOT EXISTS Raw_Materials_Per_Machine (
        ID INT AUTO_INCREMENT PRIMARY KEY,
        Raw_Material VARCHAR(255) NOT NULL,
        Stock_Quantity INT NOT NULL DEFAULT 0,
        Machine_Type VARCHAR(255) NOT NULL,
        Cost_Per_Unit DECIMAL(12,2) NOT NULL DEFAULT 0,
        Total_Value DECIMAL(12,2) NOT NULL DEFAULT 0,
        Archived TINYINT(1) NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (!$conn->query($sql)) {
        send_json(['success' => false, 'message' => 'Could not prepare raw materials table.'], 500);
    }

    ensure_column($conn, 'Raw_Materials_Per_Machine', 'Raw_Material', 'VARCHAR(255) NOT NULL DEFAULT \'\'');
    ensure_column($conn, 'Raw_Materials_Per_Machine', 'Stock_Quantity', 'INT NOT NULL DEFAULT 0');
    ensure_column($conn, 'Raw_Materials_Per_Machine', 'Machine_Type', 'VARCHAR(255) NOT NULL DEFAULT \'\'');
    ensure_column($conn, 'Raw_Materials_Per_Machine', 'Cost_Per_Unit', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
    ensure_column($conn, 'Raw_Materials_Per_Machine', 'Total_Value', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
    ensure_column($conn, 'Raw_Materials_Per_Machine', 'Archived', 'TINYINT(1) NOT NULL DEFAULT 0');
}

function ensure_totals_table(mysqli $conn): void {
    $sql = "CREATE TABLE IF NOT EXISTS Total_Raw_Materials_Per_Machine (
        ID INT AUTO_INCREMENT PRIMARY KEY,
        Machine VARCHAR(255) NOT NULL,
        Total_Raw_Materials INT NOT NULL DEFAULT 0,
        Total_Material_Value DECIMAL(12,2) NOT NULL DEFAULT 0,
        Archived TINYINT(1) NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (!$conn->query($sql)) {
        send_json(['success' => false, 'message' => 'Could not prepare totals table.'], 500);
    }

    ensure_column($conn, 'Total_Raw_Materials_Per_Machine', 'Machine', 'VARCHAR(255) NOT NULL DEFAULT \'\'');
    ensure_column($conn, 'Total_Raw_Materials_Per_Machine', 'Total_Raw_Materials', 'INT NOT NULL DEFAULT 0');
    ensure_column($conn, 'Total_Raw_Materials_Per_Machine', 'Total_Material_Value', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
    ensure_column($conn, 'Total_Raw_Materials_Per_Machine', 'Archived', 'TINYINT(1) NOT NULL DEFAULT 0');
}

function material_to_row(array $row): array {
    return [
        'id' => (int)($row['ID'] ?? 0),
        'rawMaterial' => $row['Raw_Material'] ?? '',
        'quantity' => (int)($row['Stock_Quantity'] ?? 0),
        'unit' => '',
        'machineType' => $row['Machine_Type'] ?? '',
        'usedFor' => '',
        'cost' => (float)($row['Cost_Per_Unit'] ?? 0),
        'archived' => (int)($row['Archived'] ?? 0) === 1,
    ];
}

function total_to_row(array $row): array {
    $totalRawMaterials = (int)($row['Total_Raw_Materials'] ?? 0);
    $totalMaterialValue = (float)($row['Total_Material_Value'] ?? 0);
    return [
        'id' => (int)($row['ID'] ?? 0),
        'machineName' => $row['Machine'] ?? '',
        'machineType' => $row['Machine'] ?? '',
        'archived' => (int)($row['Archived'] ?? 0) === 1,
        'totalRawMaterials' => $totalRawMaterials,
        'totalQuantity' => $totalRawMaterials,
        'totalMaterialValue' => $totalMaterialValue,
        'totalValue' => $totalMaterialValue,
    ];
}

function load_inventory(mysqli $conn, bool $archived = false): array {
    $flag = $archived ? 1 : 0;
    $result = $conn->query('SELECT ID, Raw_Material, Stock_Quantity, Machine_Type, Cost_Per_Unit, Total_Value, Archived FROM Raw_Materials_Per_Machine WHERE COALESCE(Archived, 0) = ' . $flag . ' ORDER BY ID DESC');
    if (!$result) {
        send_json(['success' => false, 'message' => 'Could not load raw materials.'], 500);
    }
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = material_to_row($row);
    }
    return $items;
}

function load_totals(mysqli $conn, bool $archived = false): array {
    $flag = $archived ? 1 : 0;
    $result = $conn->query('SELECT ID, Machine, Total_Raw_Materials, Total_Material_Value, Archived FROM Total_Raw_Materials_Per_Machine WHERE COALESCE(Archived, 0) = ' . $flag . ' ORDER BY ID DESC');
    if (!$result) {
        send_json(['success' => false, 'message' => 'Could not load totals.'], 500);
    }
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = total_to_row($row);
    }
    return $items;
}

function sync_totals(mysqli $conn): void {
    $activeResult = $conn->query('SELECT Machine_Type, COUNT(*) AS material_count, COALESCE(SUM(Total_Value), 0) AS material_value FROM Raw_Materials_Per_Machine WHERE COALESCE(Archived, 0) = 0 GROUP BY Machine_Type');
    if (!$activeResult) {
        send_json(['success' => false, 'message' => 'Could not recalculate totals.'], 500);
    }

    $existing = [];
    $existingResult = $conn->query('SELECT ID, Machine FROM Total_Raw_Materials_Per_Machine');
    if ($existingResult) {
        while ($row = $existingResult->fetch_assoc()) {
            $existing[trim((string)($row['Machine'] ?? ''))] = (int)($row['ID'] ?? 0);
        }
    }

    $seen = [];
    $updateStmt = $conn->prepare('UPDATE Total_Raw_Materials_Per_Machine SET Total_Raw_Materials = ?, Total_Material_Value = ?, Archived = 0 WHERE ID = ?');
    $insertStmt = $conn->prepare('INSERT INTO Total_Raw_Materials_Per_Machine (Machine, Total_Raw_Materials, Total_Material_Value, Archived) VALUES (?, ?, ?, 0)');
    if (!$updateStmt || !$insertStmt) {
        send_json(['success' => false, 'message' => 'Could not prepare totals statements.'], 500);
    }

    while ($row = $activeResult->fetch_assoc()) {
        $machine = trim((string)($row['Machine_Type'] ?? ''));
        if ($machine === '') {
            continue;
        }

        $countValue = (int)($row['material_count'] ?? 0);
        $valueValue = (float)($row['material_value'] ?? 0);
        $seen[$machine] = true;

        if (isset($existing[$machine])) {
            $rowId = (int)$existing[$machine];
            $updateStmt->bind_param('idi', $countValue, $valueValue, $rowId);
            if (!$updateStmt->execute()) {
                send_json(['success' => false, 'message' => 'Could not update totals.'], 500);
            }
        } else {
            $insertStmt->bind_param('sid', $machine, $countValue, $valueValue);
            if (!$insertStmt->execute()) {
                send_json(['success' => false, 'message' => 'Could not save totals.'], 500);
            }
        }
    }

    $missingStmt = $conn->prepare('UPDATE Total_Raw_Materials_Per_Machine SET Total_Raw_Materials = 0, Total_Material_Value = 0 WHERE Machine = ?');
    if ($missingStmt) {
        foreach ($existing as $machine => $rowId) {
            if (!isset($seen[$machine])) {
                $machineName = $machine;
                $missingStmt->bind_param('s', $machineName);
                $missingStmt->execute();
            }
        }
        $missingStmt->close();
    }

    $updateStmt->close();
    $insertStmt->close();
}

if (!isset($_SESSION['loggedInUser'])) {
    send_json(['success' => false, 'message' => 'Admin login required.'], 401);
}

ensure_raw_materials_table($conn);
ensure_totals_table($conn);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$archived = (int)($_GET['archived'] ?? 0) === 1;

if ($method === 'GET') {
    send_json([
        'success' => true,
        'machineInventory' => load_inventory($conn, $archived),
        'availableMachines' => load_totals($conn, $archived),
    ]);
}

if ($method === 'POST' && $action === 'save') {
    $data = read_json_body();
    $items = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];

    $conn->begin_transaction();
    try {
        $conn->query('DELETE FROM Raw_Materials_Per_Machine WHERE COALESCE(Archived, 0) = 0');
        $stmt = $conn->prepare('INSERT INTO Raw_Materials_Per_Machine (Raw_Material, Stock_Quantity, Machine_Type, Cost_Per_Unit, Total_Value, Archived) VALUES (?, ?, ?, ?, ?, 0)');
        if (!$stmt) {
            throw new Exception('Could not prepare raw materials insert.');
        }

        foreach ($items as $item) {
            $rawMaterial = trim((string)($item['rawMaterial'] ?? ''));
            $quantity = (int)($item['quantity'] ?? 0);
            $machineType = trim((string)($item['machineType'] ?? ''));
            $cost = (float)($item['cost'] ?? 0);
            $totalValue = $quantity * $cost;

            if ($rawMaterial === '' || $machineType === '') {
                continue;
            }

            $stmt->bind_param('sissd', $rawMaterial, $quantity, $machineType, $cost, $totalValue);
            if (!$stmt->execute()) {
                throw new Exception('Could not save raw material row.');
            }
        }

        sync_totals($conn);
        $conn->commit();

        send_json([
            'success' => true,
            'machineInventory' => load_inventory($conn),
            'availableMachines' => load_totals($conn),
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        send_json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($method === 'POST' && in_array($action, ['add_machine', 'update_machine'], true)) {
    $data = read_json_body();
    $machineName = trim((string)($data['machineName'] ?? $data['oldMachineName'] ?? ''));
    $machineId = (int)($data['machineId'] ?? 0);

    if ($machineName === '') {
        send_json(['success' => false, 'message' => 'Machine name is required.'], 422);
    }

    $stmt = null;
    if ($action === 'add_machine') {
        $stmt = $conn->prepare('UPDATE Total_Raw_Materials_Per_Machine SET Archived = 0 WHERE Machine = ?');
        if ($stmt) {
            $stmt->bind_param('s', $machineName);
            $stmt->execute();
            if ($stmt->affected_rows === 0) {
                $stmt->close();
                $stmt = $conn->prepare('INSERT INTO Total_Raw_Materials_Per_Machine (Machine, Total_Raw_Materials, Total_Material_Value, Archived) VALUES (?, 0, 0, 0)');
                if (!$stmt) {
                    send_json(['success' => false, 'message' => 'Could not prepare machine insert.'], 500);
                }
                $stmt->bind_param('s', $machineName);
                if (!$stmt->execute()) {
                    send_json(['success' => false, 'message' => 'Could not save machine.'], 500);
                }
            }
        } else {
            send_json(['success' => false, 'message' => 'Could not prepare machine update.'], 500);
        }
    }

    if ($action === 'update_machine') {
        $oldMachineName = trim((string)($data['oldMachineName'] ?? ''));
        if ($machineId > 0) {
            $stmt = $conn->prepare('UPDATE Total_Raw_Materials_Per_Machine SET Machine = ?, Archived = 0 WHERE ID = ?');
            if (!$stmt) {
                send_json(['success' => false, 'message' => 'Could not prepare machine rename.'], 500);
            }
            $stmt->bind_param('si', $machineName, $machineId);
        } elseif ($oldMachineName !== '') {
            $stmt = $conn->prepare('UPDATE Total_Raw_Materials_Per_Machine SET Machine = ?, Archived = 0 WHERE Machine = ?');
            if (!$stmt) {
                send_json(['success' => false, 'message' => 'Could not prepare machine rename.'], 500);
            }
            $stmt->bind_param('ss', $machineName, $oldMachineName);
        } else {
            $stmt = $conn->prepare('UPDATE Total_Raw_Materials_Per_Machine SET Machine = ?, Archived = 0 WHERE Machine = ?');
            if (!$stmt) {
                send_json(['success' => false, 'message' => 'Could not prepare machine rename.'], 500);
            }
            $stmt->bind_param('ss', $machineName, $machineName);
        }

        if (!$stmt->execute()) {
            send_json(['success' => false, 'message' => 'Could not update machine.'], 500);
        }
        $stmt->close();
    }

    sync_totals($conn);
    send_json(['success' => true, 'availableMachines' => load_totals($conn)]);
}

if ($method === 'POST' && $action === 'update_item') {
    $data = read_json_body();
    $id = (int)($data['id'] ?? 0);
    $rawMaterial = trim((string)($data['rawMaterial'] ?? ''));
    $quantity = (int)($data['quantity'] ?? 0);
    $machineType = trim((string)($data['machineType'] ?? ''));
    $cost = (float)($data['cost'] ?? 0);

    if ($id < 1) {
        send_json(['success' => false, 'message' => 'Invalid raw material.'], 422);
    }

    if ($rawMaterial === '' || $machineType === '') {
        send_json(['success' => false, 'message' => 'Raw material and machine type are required.'], 422);
    }

    $totalValue = $quantity * $cost;
    $stmt = $conn->prepare('UPDATE Raw_Materials_Per_Machine SET Raw_Material = ?, Stock_Quantity = ?, Machine_Type = ?, Cost_Per_Unit = ?, Total_Value = ?, Archived = 0 WHERE ID = ?');
    if (!$stmt) {
        send_json(['success' => false, 'message' => 'Could not prepare raw material update.'], 500);
    }

    $stmt->bind_param('sissdi', $rawMaterial, $quantity, $machineType, $cost, $totalValue, $id);
    if (!$stmt->execute()) {
        $stmt->close();
        send_json(['success' => false, 'message' => 'Could not update raw material row.'], 500);
    }
    $stmt->close();

    sync_totals($conn);
    send_json([
        'success' => true,
        'machineInventory' => load_inventory($conn),
        'availableMachines' => load_totals($conn),
    ]);
}

if ($method === 'POST' && in_array($action, ['archive_item', 'restore_item', 'delete_item'], true)) {
    $data = read_json_body();
    $id = (int)($data['id'] ?? 0);
    if ($id < 1) {
        send_json(['success' => false, 'message' => 'Invalid raw material.'], 422);
    }

    if ($action === 'delete_item') {
        $stmt = $conn->prepare('DELETE FROM Raw_Materials_Per_Machine WHERE ID = ?');
        if (!$stmt) {
            send_json(['success' => false, 'message' => 'Could not prepare delete statement.'], 500);
        }
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            send_json(['success' => false, 'message' => 'Raw material could not be deleted.'], 500);
        }
        $stmt->close();
    } else {
        $archivedValue = isset($data['archived']) ? (int)$data['archived'] : ($action === 'archive_item' ? 1 : 0);
        $stmt = $conn->prepare('UPDATE Raw_Materials_Per_Machine SET Archived = ? WHERE ID = ?');
        if (!$stmt) {
            send_json(['success' => false, 'message' => 'Could not prepare archive statement.'], 500);
        }
        $stmt->bind_param('ii', $archivedValue, $id);
        if (!$stmt->execute()) {
            send_json(['success' => false, 'message' => 'Raw material could not be updated.'], 500);
        }
        $stmt->close();
    }

    sync_totals($conn);
    send_json(['success' => true, 'machineInventory' => load_inventory($conn), 'availableMachines' => load_totals($conn)]);
}

if ($method === 'POST' && in_array($action, ['archive_machine', 'restore_machine', 'delete_machine'], true)) {
    $data = read_json_body();
    $machineId = (int)($data['machineId'] ?? 0);
    $machineName = trim((string)($data['machineName'] ?? ''));

    if ($action === 'delete_machine') {
        if ($machineId > 0) {
            $stmt = $conn->prepare('DELETE FROM Total_Raw_Materials_Per_Machine WHERE ID = ?');
            if (!$stmt) {
                send_json(['success' => false, 'message' => 'Could not prepare machine delete.'], 500);
            }
            $stmt->bind_param('i', $machineId);
            if (!$stmt->execute()) {
                send_json(['success' => false, 'message' => 'Could not delete machine.'], 500);
            }
            $stmt->close();
        } elseif ($machineName !== '') {
            $stmt = $conn->prepare('DELETE FROM Total_Raw_Materials_Per_Machine WHERE Machine = ?');
            if (!$stmt) {
                send_json(['success' => false, 'message' => 'Could not prepare machine delete.'], 500);
            }
            $stmt->bind_param('s', $machineName);
            if (!$stmt->execute()) {
                send_json(['success' => false, 'message' => 'Could not delete machine.'], 500);
            }
            $stmt->close();
        } else {
            send_json(['success' => false, 'message' => 'Invalid machine.'], 422);
        }

        if ($machineName !== '') {
            $stmt = $conn->prepare('DELETE FROM Raw_Materials_Per_Machine WHERE Machine_Type = ?');
            if ($stmt) {
                $stmt->bind_param('s', $machineName);
                $stmt->execute();
                $stmt->close();
            }
        }

        sync_totals($conn);
        send_json(['success' => true, 'availableMachines' => load_totals($conn)]);
    }

    if ($machineName === '' && $machineId > 0) {
        $lookup = $conn->prepare('SELECT Machine FROM Total_Raw_Materials_Per_Machine WHERE ID = ? LIMIT 1');
        if ($lookup) {
            $lookup->bind_param('i', $machineId);
            $lookup->execute();
            $result = $lookup->get_result();
            if ($row = $result ? $result->fetch_assoc() : null) {
                $machineName = (string)($row['Machine'] ?? '');
            }
            $lookup->close();
        }
    }

    if ($machineName === '') {
        send_json(['success' => false, 'message' => 'Invalid machine.'], 422);
    }

    $archivedValue = isset($data['archived']) ? (int)$data['archived'] : ($action === 'archive_machine' ? 1 : 0);
    $stmt = $conn->prepare('UPDATE Total_Raw_Materials_Per_Machine SET Archived = ? WHERE ' . ($machineId > 0 ? 'ID = ?' : 'Machine = ?'));
    if (!$stmt) {
        send_json(['success' => false, 'message' => 'Could not prepare machine archive statement.'], 500);
    }
    if ($machineId > 0) {
        $stmt->bind_param('ii', $archivedValue, $machineId);
    } else {
        $stmt->bind_param('is', $archivedValue, $machineName);
    }
    if (!$stmt->execute()) {
        send_json(['success' => false, 'message' => 'Could not update machine archive state.'], 500);
    }
    $stmt->close();

    $rawStmt = $conn->prepare('UPDATE Raw_Materials_Per_Machine SET Archived = ? WHERE Machine_Type = ?');
    if ($rawStmt) {
        $rawStmt->bind_param('is', $archivedValue, $machineName);
        $rawStmt->execute();
        $rawStmt->close();
    }

    sync_totals($conn);
    send_json(['success' => true, 'availableMachines' => load_totals($conn), 'machineInventory' => load_inventory($conn)]);
}

send_json(['success' => false, 'message' => 'Invalid request.'], 405);