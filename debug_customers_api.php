<?php
// Simple debug endpoint (CLI/web) to verify customers.php behavior.
// Usage: open in browser while logged-in, or curl to it.

require_once __DIR__ . '/Includes/auth.php';
// NOTE: This file does not call requireLogin() intentionally.

$payload = [
  'method' => $_SERVER['REQUEST_METHOD'] ?? '',
  'get' => $_GET,
  'raw' => file_get_contents('php://input'),
];

header('Content-Type: application/json; charset=utf-8');
echo json_encode($payload);

