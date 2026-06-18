<?php
require 'config/db.php';

echo "=== Testing Database Connection ===\n\n";

$tables = [
    'admin_accounts',
    'customers',
    'machines',
    'orders',
    'Raw_Materials_Per_Machine',
    'Total_Raw_Materials_Per_Machine',
    'activity_records',
];

foreach ($tables as $table) {
    echo "Checking {$table}:\n";
    $result = $conn->query("SELECT COUNT(*) AS count FROM {$table}");
    if (!$result) {
        echo "Query failed: " . $conn->error . "\n\n";
        continue;
    }

    $row = $result->fetch_assoc();
    echo "Row count: " . $row['count'] . "\n";

    $sample = $conn->query("SELECT * FROM {$table} LIMIT 3");
    if ($sample) {
        while ($sampleRow = $sample->fetch_assoc()) {
            echo json_encode($sampleRow) . "\n";
        }
    }
    echo "\n";
}

$conn->close();
