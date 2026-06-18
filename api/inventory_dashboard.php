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

function load_current_inventory_rows(mysqli $conn): array {
    $rows = [];
    $result = $conn->query('SELECT Raw_Material, Stock_Quantity, Machine_Type, Cost_Per_Unit FROM Raw_Materials_Per_Machine ORDER BY ID ASC');
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = [
                'rawMaterial' => $row['Raw_Material'] ?? '',
                'quantity' => (int)($row['Stock_Quantity'] ?? 0),
                'machineType' => $row['Machine_Type'] ?? '',
                'cost' => (float)($row['Cost_Per_Unit'] ?? 0),
            ];
        }
    }
    return $rows;
}

function compute_dashboard_from_items(array $rows): array {
    $totalValue = 0.0;
    $totalQty = 0;
    $byCategoryQty = [];
    $status = [
        'in_stock' => 0,
        'low_stock' => 0,
        'out_of_stock' => 0,
    ];
    $top = [];

    foreach ($rows as $item) {
        $qty = (int)($item['quantity'] ?? 0);
        $cost = (float)($item['cost'] ?? 0);
        $value = $qty * $cost;
        $machineType = trim((string)($item['machineType'] ?? ''));
        if ($machineType === '') {
            $machineType = 'Uncategorized';
        }

        $totalValue += $value;
        $totalQty += $qty;

        if (!isset($byCategoryQty[$machineType])) {
            $byCategoryQty[$machineType] = 0;
        }
        $byCategoryQty[$machineType] += $qty;

        if ($qty === 0) {
            $status['out_of_stock']++;
        } elseif ($qty <= 25) {
            $status['low_stock']++;
        } else {
            $status['in_stock']++;
        }

        $top[] = [
            'name' => $item['rawMaterial'] ?? '',
            'value' => $value,
        ];
    }

    arsort($byCategoryQty);
    usort($top, function ($a, $b) {
        return $b['value'] <=> $a['value'];
    });

    return [
        'totalInventoryValue' => (float)$totalValue,
        'totalQuantity' => (int)$totalQty,
        'charts' => [
            'category' => [
                'labels' => array_keys(array_slice($byCategoryQty, 0, 5, true)),
                'values' => array_values(array_slice($byCategoryQty, 0, 5, true)),
            ],
            'status' => [
                'labels' => ['In Stock', 'Low Stock', 'Out of Stock', 'On Order'],
                'values' => [
                    (int)$status['in_stock'],
                    (int)$status['low_stock'],
                    (int)$status['out_of_stock'],
                    0,
                ],
            ],
            'topItems' => [
                'labels' => array_map(function ($row) { return $row['name']; }, array_slice($top, 0, 10)),
                'values' => array_map(function ($row) { return (float)$row['value']; }, array_slice($top, 0, 10)),
            ],
        ],
        'inventoryMetrics' => [
            'lowStockCount' => (int)$status['low_stock'],
            'outOfStockCount' => (int)$status['out_of_stock'],
        ],
    ];
}

$rows = load_current_inventory_rows($conn);
$computed = compute_dashboard_from_items($rows);
$computed['inventoryValueOverTime'] = [
    'labels' => [date('M d')],
    'values' => [(float)$computed['totalInventoryValue']],
];
$computed['success'] = true;
$computed['mode'] = 'current-only';
send_json($computed);


