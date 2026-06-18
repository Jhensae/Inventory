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

function ensure_machines_table(mysqli $conn): void {
    $sql = "CREATE TABLE IF NOT EXISTS machines (
        ID INT AUTO_INCREMENT PRIMARY KEY,
        Machine_Name VARCHAR(255) NOT NULL,
        Total_Stock_Qty INT NOT NULL DEFAULT 0,
        In_Production_Units INT NOT NULL DEFAULT 0,
        Completed_Units INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (!$conn->query($sql)) {
        send_json(['success' => false, 'message' => 'Could not prepare machines table.'], 500);
    }
}

function ensure_archived_machines_table(mysqli $conn): void {
    $sql = "CREATE TABLE IF NOT EXISTS archived_machines (
        ID INT PRIMARY KEY,
        Machine_Name VARCHAR(255) NOT NULL,
        Total_Stock_Qty INT NOT NULL DEFAULT 0,
        In_Production_Units INT NOT NULL DEFAULT 0,
        Completed_Units INT NOT NULL DEFAULT 0,
        Archived_At DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (!$conn->query($sql)) {
        send_json(['success' => false, 'message' => 'Could not prepare archived machines table.'], 500);
    }
}

function machine_to_row(array $row): array {
    return [
        'id' => (int)($row['ID'] ?? 0),
        'machineName' => $row['Machine_Name'] ?? '',
        'machineType' => '',
        'status' => 'Operational',
        'lastMaintenance' => '',
        'stockQuantity' => (int)($row['Total_Stock_Qty'] ?? 0),
        'inProductionUnits' => (int)($row['In_Production_Units'] ?? 0),
        'completedUnits' => (int)($row['Completed_Units'] ?? 0),
        'archived' => false,
    ];
}

if (!isset($_SESSION['loggedInUser'])) {
    send_json(['success' => false, 'message' => 'Admin login required.'], 401);
}

ensure_machines_table($conn);
ensure_archived_machines_table($conn);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    if ((int)($_GET['archived'] ?? 0) === 1) {
        $result = $conn->query('SELECT ID, Machine_Name, Total_Stock_Qty, In_Production_Units, Completed_Units FROM archived_machines ORDER BY Archived_At DESC, ID DESC');
        if (!$result) {
            send_json(['success' => false, 'message' => 'Could not load archived machines.'], 500);
        }

        $machines = [];
        while ($row = $result->fetch_assoc()) {
            $machine = machine_to_row($row);
            $machine['archived'] = true;
            $machines[] = $machine;
        }

        send_json(['success' => true, 'machines' => $machines]);
    }

    $result = $conn->query('SELECT ID, Machine_Name, Total_Stock_Qty, In_Production_Units, Completed_Units FROM machines ORDER BY ID DESC');
    if (!$result) {
        send_json(['success' => false, 'message' => 'Could not load machines.'], 500);
    }

    $machines = [];
    while ($row = $result->fetch_assoc()) {
        $machines[] = machine_to_row($row);
    }

    send_json(['success' => true, 'machines' => $machines]);
}

if ($method === 'POST' && in_array($action, ['add', 'update'], true)) {
    $data = read_json_body();
    $id = (int)($data['id'] ?? 0);
    $name = trim((string)($data['machineName'] ?? ''));
    $stock = (int)($data['stockQuantity'] ?? 0);
    $inProd = (int)($data['inProductionUnits'] ?? 0);
    $completed = (int)($data['completedUnits'] ?? 0);

    if ($name === '') {
        send_json(['success' => false, 'message' => 'Machine name is required.'], 422);
    }

    if ($action === 'add' || $id < 1) {
        $stmt = $conn->prepare('INSERT INTO machines (Machine_Name, Total_Stock_Qty, In_Production_Units, Completed_Units) VALUES (?, ?, ?, ?)');
        if (!$stmt) {
            send_json(['success' => false, 'message' => 'Could not prepare machine insert.'], 500);
        }
        $stmt->bind_param('siii', $name, $stock, $inProd, $completed);
        if (!$stmt->execute()) {
            send_json(['success' => false, 'message' => 'Machine could not be saved.'], 500);
        }
        $savedId = (int)$conn->insert_id;
    } else {
        $stmt = $conn->prepare('UPDATE machines SET Machine_Name = ?, Total_Stock_Qty = ?, In_Production_Units = ?, Completed_Units = ? WHERE ID = ?');
        if (!$stmt) {
            send_json(['success' => false, 'message' => 'Could not prepare machine update.'], 500);
        }
        $stmt->bind_param('siiii', $name, $stock, $inProd, $completed, $id);
        if (!$stmt->execute()) {
            send_json(['success' => false, 'message' => 'Machine could not be updated.'], 500);
        }
        $savedId = $id;
    }

    $result = $conn->query('SELECT ID, Machine_Name, Total_Stock_Qty, In_Production_Units, Completed_Units FROM machines WHERE ID = ' . (int)$savedId . ' LIMIT 1');
    $row = $result ? $result->fetch_assoc() : null;
    send_json(['success' => true, 'machine' => $row ? machine_to_row($row) : null]);
}

if ($method === 'POST' && in_array($action, ['archive', 'delete'], true)) {
    $data = read_json_body();
    $ids = $data['id'] ?? [];
    $ids = is_array($ids) ? array_values(array_filter(array_map('intval', $ids))) : [(int)$ids];
    $ids = array_values(array_filter($ids, static fn($value) => $value > 0));

    if (!$ids) {
        send_json(['success' => false, 'message' => 'Invalid machine.'], 422);
    }

    if ($action === 'archive') {
        $toArchive = (int)($data['archived'] ?? 1) === 1;

        if ($toArchive) {
            $select = $conn->prepare('SELECT ID, Machine_Name, Total_Stock_Qty, In_Production_Units, Completed_Units FROM machines WHERE ID = ? LIMIT 1');
            $archiveInsert = $conn->prepare('INSERT INTO archived_machines (ID, Machine_Name, Total_Stock_Qty, In_Production_Units, Completed_Units, Archived_At) VALUES (?, ?, ?, ?, ?, NOW())');
            $deleteActive = $conn->prepare('DELETE FROM machines WHERE ID = ?');
            if (!$select || !$archiveInsert || !$deleteActive) {
                send_json(['success' => false, 'message' => 'Could not prepare machine archive statement.'], 500);
            }

            $conn->begin_transaction();
            try {
                foreach ($ids as $id) {
                    $select->bind_param('i', $id);
                    if (!$select->execute()) {
                        throw new RuntimeException('Could not read machine for archiving.');
                    }
                    $result = $select->get_result();
                    $row = $result ? $result->fetch_assoc() : null;
                    if (!$row) {
                        throw new RuntimeException('Machine not found.');
                    }

                    $machineName = (string)($row['Machine_Name'] ?? '');
                    $stock = (int)($row['Total_Stock_Qty'] ?? 0);
                    $inProd = (int)($row['In_Production_Units'] ?? 0);
                    $completed = (int)($row['Completed_Units'] ?? 0);

                    $archiveInsert->bind_param('isiii', $id, $machineName, $stock, $inProd, $completed);
                    if (!$archiveInsert->execute()) {
                        throw new RuntimeException('Could not archive machine.');
                    }

                    $deleteActive->bind_param('i', $id);
                    if (!$deleteActive->execute()) {
                        throw new RuntimeException('Could not remove active machine.');
                    }
                }

                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                send_json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            send_json(['success' => true]);
        }

        $restoreSelect = $conn->prepare('SELECT ID, Machine_Name, Total_Stock_Qty, In_Production_Units, Completed_Units FROM archived_machines WHERE ID = ? LIMIT 1');
        $restoreInsert = $conn->prepare('INSERT INTO machines (ID, Machine_Name, Total_Stock_Qty, In_Production_Units, Completed_Units) VALUES (?, ?, ?, ?, ?)');
        $deleteArchived = $conn->prepare('DELETE FROM archived_machines WHERE ID = ?');
        if (!$restoreSelect || !$restoreInsert || !$deleteArchived) {
            send_json(['success' => false, 'message' => 'Could not prepare machine restore statement.'], 500);
        }

        $conn->begin_transaction();
        try {
            foreach ($ids as $id) {
                $restoreSelect->bind_param('i', $id);
                if (!$restoreSelect->execute()) {
                    throw new RuntimeException('Could not read archived machine.');
                }
                $result = $restoreSelect->get_result();
                $row = $result ? $result->fetch_assoc() : null;
                if (!$row) {
                    throw new RuntimeException('Archived machine not found.');
                }

                $machineName = (string)($row['Machine_Name'] ?? '');
                $stock = (int)($row['Total_Stock_Qty'] ?? 0);
                $inProd = (int)($row['In_Production_Units'] ?? 0);
                $completed = (int)($row['Completed_Units'] ?? 0);

                $restoreInsert->bind_param('isiii', $id, $machineName, $stock, $inProd, $completed);
                if (!$restoreInsert->execute()) {
                    throw new RuntimeException('Could not restore machine.');
                }

                $deleteArchived->bind_param('i', $id);
                if (!$deleteArchived->execute()) {
                    throw new RuntimeException('Could not remove machine from archive.');
                }
            }

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            send_json(['success' => false, 'message' => $e->getMessage()], 500);
        }

        send_json(['success' => true]);
    }

    $deleteArchived = $conn->prepare('DELETE FROM archived_machines WHERE ID = ?');
    if (!$deleteArchived) {
        send_json(['success' => false, 'message' => 'Could not prepare archived machine delete.'], 500);
    }

    $conn->begin_transaction();
    try {
        foreach ($ids as $id) {
            $deleteArchived->bind_param('i', $id);
            if (!$deleteArchived->execute()) {
                throw new RuntimeException('Could not delete archived machine.');
            }
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        send_json(['success' => false, 'message' => $e->getMessage()], 500);
    }

    send_json(['success' => true]);
}

send_json(['success' => false, 'message' => 'Invalid request.'], 405);
