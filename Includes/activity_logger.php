<?php
// Centralized admin activity logger
// Writes to `activity_records` table.

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

require_once __DIR__ . '/../config/db.php';

function log_admin_activity(string $module, string $action, string $details = ''): void {
  global $conn;
  if (!($conn instanceof mysqli)) {
    return;
  }

  $user = $_SESSION['loggedInUser'] ?? 'Admin';
  $role = $_SESSION['role'] ?? 'admin';

  $module = trim($module);
  $action = trim($action);
  $details = (string)$details;

  if ($module === '' || $action === '') {
    return;
  }

  // Ensure table exists
  $conn->query("CREATE TABLE IF NOT EXISTS activity_records (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    `User` VARCHAR(255) NOT NULL,
    `Role` VARCHAR(100) NOT NULL,
    `Module` VARCHAR(100) NOT NULL,
    `Action` VARCHAR(200) NOT NULL,
    `Details` TEXT,
    `Timestamp` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  $stmt = $conn->prepare(
    'INSERT INTO activity_records (`User`, `Role`, `Module`, `Action`, `Details`, `Timestamp`) VALUES (?, ?, ?, ?, ?, ?)'
  );
  if (!$stmt) {
    return;
  }

  $ts = date('Y-m-d H:i:s');
  $stmt->bind_param('ssssss', $user, $role, $module, $action, $details, $ts);
  $stmt->execute();
  $stmt->close();
}

?>

