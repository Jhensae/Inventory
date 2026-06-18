<?php
session_start();
require_once 'config/db.php';
require_once 'Includes/auth.php';

requireLogin();

echo "<pre>";
echo "=== Customer API Debug ===\n\n";
echo "Session Info:\n";
echo "Logged In User: " . ($_SESSION['loggedInUser'] ?? 'NOT SET') . "\n";
echo "Role: " . ($_SESSION['role'] ?? 'NOT SET') . "\n\n";

$result = $conn->query('SELECT ID, Name, Location, Date, Contact, Email, Unit_Purchased, Quantity FROM customers ORDER BY ID DESC');
if (!$result) {
    echo "Query failed: " . $conn->error . "\n";
} else {
    $customers = [];
    while ($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }
    echo "Raw query returned " . count($customers) . " rows\n";
    echo json_encode(['success' => true, 'customers' => $customers], JSON_PRETTY_PRINT) . "\n";
}

echo "</pre>";
