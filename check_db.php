<?php
require __DIR__ . '/config/db.php';
if (!isset($conn) || $conn->connect_error) {
    echo 'fail: ' . ($conn->connect_error ?? 'no connection object');
    exit(1);
}
$res = $conn->query("SELECT DATABASE() AS db");
$row = $res ? $res->fetch_assoc() : null;
echo 'ok: ' . ($row['db'] ?? 'unknown');
?>