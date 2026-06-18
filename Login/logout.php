<?php
session_start();

// --- LOG TIME OUT ---
if (!empty($_SESSION['loggedInUser'])) {
    require_once __DIR__ . '/../config/db.php';

    $logUser = $_SESSION['loggedInUser'];
    $logRole = $_SESSION['role'] ?? 'admin';
    $logModule = 'Account';
    $logAction = 'TIME_OUT';
    $logDescription = 'Admin "' . $logUser . '" logged out.';

    $logStmt = $conn->prepare("INSERT INTO activity_records (`User`, `Role`, `Module`, `Action`, `Details`, `Timestamp`) VALUES (?, ?, ?, ?, ?, NOW())");
    if ($logStmt) {
        $logStmt->bind_param("sssss", $logUser, $logRole, $logModule, $logAction, $logDescription);
        $logStmt->execute();
        $logStmt->close();
    }
}
// --- END LOG TIME OUT ---

session_unset();
session_destroy();

header("Location: login.php");
exit();
?>