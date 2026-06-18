<?php
session_start();
require_once __DIR__ . '/../Includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/db.php';



header('Content-Type: application/json; charset=utf-8');

function ensure_activity_logs_table(mysqli $conn): void {
  $conn->query("CREATE TABLE IF NOT EXISTS activity_records (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    `User` VARCHAR(255) NOT NULL,
    `Role` VARCHAR(100) NOT NULL,
    `Module` VARCHAR(100) NOT NULL,
    `Action` VARCHAR(200) NOT NULL,
    `Details` TEXT,
    `Timestamp` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  $result = $conn->query("SHOW COLUMNS FROM activity_records LIKE 'Module'");
  if ($result && $result->num_rows === 0) {
    $conn->query("ALTER TABLE activity_records ADD COLUMN `Module` VARCHAR(100) NOT NULL AFTER `Role`");
  }
}

ensure_activity_logs_table($conn);

function send_json($data, $status = 200) {
  http_response_code($status);
  echo json_encode($data);
  exit();
}

function get_json_request_data(): array {
  $input = file_get_contents('php://input');
  if ($input === false || trim($input) === '') {
    return [];
  }

  $data = json_decode($input, true);
  return is_array($data) ? $data : [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'log_activity') {
  header('Content-Type: application/json; charset=utf-8');

  if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    send_json(['success' => false, 'message' => 'Admin only.'], 403);
  }

  $requestData = get_json_request_data();
  $module = trim((string) ($requestData['module'] ?? 'System')) ?: 'System';
  $actionType = trim((string) ($requestData['action_type'] ?? ''));
  $details = trim((string) ($requestData['details'] ?? ''));
  $user = $_SESSION['loggedInUser'] ?? 'Admin';
  $role = $_SESSION['role'] ?? 'admin';

  if ($actionType === '') {
    send_json(['success' => false, 'message' => 'Action type is required.'], 422);
  }

  ensure_activity_logs_table($conn);

  $stmt = $conn->prepare('INSERT INTO activity_records (`User`, `Role`, `Module`, `Action`, `Details`, `Timestamp`) VALUES (?, ?, ?, ?, ?, ?)');
  if (!$stmt) {
    send_json(['success' => false, 'message' => 'Could not prepare activity log statement.'], 500);
  }

  $timestamp = date('Y-m-d H:i:s');
  $stmt->bind_param('ssssss', $user, $role, $module, $actionType, $details, $timestamp);
  $stmt->execute();
  $stmt->close();

  send_json(['success' => true]);
}

$module = isset($_GET['module']) ? trim((string)$_GET['module']) : 'All';
$search = isset($_GET['search']) ? trim((string)$_GET['search']) : '';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  send_json(['success' => false, 'message' => 'Admin only.'], 403);
}

$sql = "SELECT `User` AS user, `Role` AS role, `Module` AS module, `Action` AS action, `Details` AS details, `Timestamp` AS timestamp FROM activity_records";
$where = [];
$params = [];

if ($module !== '' && strcasecmp($module, 'All') !== 0) {
  $where[] = '`Module` = ?';
  $params[] = $module;
}

if ($search !== '') {
  $where[] = '(`User` LIKE ? OR `Action` LIKE ? OR `Details` LIKE ?)';
  $params[] = '%' . $search . '%';
  $params[] = '%' . $search . '%';
  $params[] = '%' . $search . '%';
}

if ($where) {
  $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY timestamp DESC, id DESC';

$stmt = $conn->prepare($sql);
if (!$stmt) {
  send_json(['success' => false, 'message' => 'Query failed.'], 500);
}

if ($params) {
  // all are strings
  $types = str_repeat('s', count($params));
  $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$res = $stmt->get_result();
$logs = [];
while ($row = $res->fetch_assoc()) {
  $logs[] = [
    'user' => $row['user'],
    'role' => $row['role'],
    'module' => $row['module'],
    'action' => $row['action'],
    'details' => $row['details'],
    'timestamp' => $row['timestamp']
  ];
}

send_json(['success' => true, 'logs' => $logs]);

