<?php
session_start();
require_once __DIR__ . '/../Includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

function send_json($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data);
    exit();
}

function read_json_body()
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/* =========================
   ENSURE TABLES
========================= */
function ensure_customers_table(mysqli $conn): void
{
    $sql = "CREATE TABLE IF NOT EXISTS customers (
        ID INT AUTO_INCREMENT PRIMARY KEY,
        Name VARCHAR(255) NOT NULL,
        Location VARCHAR(255) NOT NULL DEFAULT '',
        Date DATE DEFAULT NULL,
        Contact VARCHAR(100) NOT NULL DEFAULT '',
        Email VARCHAR(255) NOT NULL DEFAULT '',
        Unit_Purchased VARCHAR(255) NOT NULL DEFAULT '',
        Quantity INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (!$conn->query($sql)) {
        send_json(['success' => false, 'message' => $conn->error], 500);
    }
}

/* =========================
   FORMAT ROW
========================= */
function row_to_customer(array $row): array
{
    return [
        'id' => (int) ($row['ID'] ?? 0),
        'name' => $row['Name'] ?? '',
        'location' => $row['Location'] ?? '',
        'date' => $row['Date'] ?? '',
        'phone' => $row['Contact'] ?? '',
        'email' => $row['Email'] ?? '',
        'purchasedUnit' => $row['Unit_Purchased'] ?? '',
        'quantity' => (int) ($row['Quantity'] ?? 0),
        'archived' => false,
    ];
}

/* =========================
   AUTH CHECK
========================= */
if (!isset($_SESSION['loggedInUser'])) {
    send_json(['success' => false, 'message' => 'Admin login required.'], 401);
}

ensure_customers_table($conn);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {

    // your SELECT code here

} catch (mysqli_sql_exception $e) {
    send_json([
        "success" => false,
        "message" => $e->getMessage()
    ], 500);
}
/* =========================
   GET CUSTOMERS
========================= */
if ($method === 'GET') {

    /* ARCHIVED */
    if ((int) ($_GET['archived'] ?? 0) === 1) {

        $result = $conn->query("
    SELECT
        ID,
        Name,
        Location,
        Date,
        Contact,
        Email,
        Unit_Purchased,
        Quantity
    FROM archived_customers
");

        if (!$result) {
            send_json(['success' => false, 'message' => $conn->error], 500);
        }

        $customers = [];
        while ($row = $result->fetch_assoc()) {
            $row['archived'] = true;
            $customers[] = row_to_customer($row);
        }

        send_json(['success' => true, 'customers' => $customers]);
    }

    /* ACTIVE */
    $result = $conn->query("
    SELECT
        ID,
        Name,
        Location,
        Date,
        Contact,
        Email,
        Unit_Purchased,
        Quantity
    FROM customers
");

    if (!$result) {
        send_json([
            "success" => false,
            "message" => $conn->error
        ], 500);
    }

    $customers = [];
    while ($row = $result->fetch_assoc()) {
        $customers[] = row_to_customer($row);
    }

    send_json(['success' => true, 'customers' => $customers]);
}

/* =========================
   SAVE (INSERT / UPDATE)
========================= */
if ($method === 'POST' && $action === 'save') {

    $data = read_json_body();

    $id = (int) ($data['id'] ?? 0);
    $name = trim($data['name'] ?? '');
    $location = trim($data['location'] ?? '');
    $date = $data['date'] ?: null;
    $contact = trim($data['phone'] ?? '');
    $email = trim($data['email'] ?? '');
    $unit = trim($data['purchasedUnit'] ?? '');
    $quantity = (int) ($data['quantity'] ?? 0);

    if ($name === '') {
        send_json(['success' => false, 'message' => 'Name required'], 422);
    }

    if ($id > 0) {

        $stmt = $conn->prepare("
            UPDATE customers 
            SET Name=?, Location=?, Date=?, Contact=?, Email=?, Unit_Purchased=?, Quantity=?
            WHERE ID=?
        ");

        $stmt->bind_param(
            "ssssssii",
            $name,
            $location,
            $date,
            $contact,
            $email,
            $unit,
            $quantity,
            $id
        );

    } else {

        $stmt = $conn->prepare("
            INSERT INTO customers 
            (Name, Location, Date, Contact, Email, Unit_Purchased, Quantity)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "ssssssi",
            $name,
            $location,
            $date,
            $contact,
            $email,
            $unit,
            $quantity
        );
    }

    if (!$stmt->execute()) {
        send_json(['success' => false, 'message' => $stmt->error], 500);
    }

    send_json(['success' => true]);
}

/* =========================
   ARCHIVE / RESTORE
========================= */
if ($method === 'POST' && $action === 'archive') {

    $data = read_json_body();
    $id = (int) ($data['id'] ?? 0);
    $archived = (int) ($data['archived'] ?? 1);

    if ($id < 1) {
        send_json(['success' => false, 'message' => 'Invalid ID'], 422);
    }

    $conn->query("CREATE TABLE IF NOT EXISTS archived_customers LIKE customers");

 /* ARCHIVE */
if ($archived === 1) {

    $stmt = $conn->prepare("SELECT * FROM customers WHERE ID=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        send_json([
            'success' => false,
            'message' => 'Customer not found'
        ], 404);
    }

    $insert = $conn->prepare("
        INSERT INTO archived_customers
        (
            ID,
            Name,
            Location,
            Date,
            Contact,
            Email,
            Unit_Purchased,
            Quantity
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $insert->bind_param(
        "issssssi",
        $row['ID'],
        $row['Name'],
        $row['Location'],
        $row['Date'],
        $row['Contact'],
        $row['Email'],
        $row['Unit_Purchased'],
        $row['Quantity']
    );

    $insert->execute();

    $delete = $conn->prepare("DELETE FROM customers WHERE ID=?");
    $delete->bind_param("i", $id);
    $delete->execute();

    send_json([
        'success' => true
    ]);
}

    /* RESTORE */
    if ($archived === 0) {

        $stmt = $conn->prepare("SELECT * FROM archived_customers WHERE ID=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row) {
            send_json(['success' => false, 'message' => 'Not found'], 404);
        }

        $insert = $conn->prepare("
            INSERT INTO customers
            (ID, Name, Location, Date, Contact, Email, Unit_Purchased, Quantity)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $insert->bind_param(
            "issssssi",
            $row['ID'],
            $row['Name'],
            $row['Location'],
            $row['Date'],
            $row['Contact'],
            $row['Email'],
            $row['Unit_Purchased'],
            $row['Quantity']
        );

        $insert->execute();

        $conn->query("DELETE FROM archived_customers WHERE ID=$id");

        send_json(['success' => true]);
    }

    send_json(['success' => false, 'message' => 'Invalid action'], 400);
}

/* =========================
   DELETE ARCHIVED
========================= */
if ($method === 'POST' && $action === 'delete') {

    $data = read_json_body();
    $id = (int) ($data['id'] ?? 0);

    if ($id < 1) {
        send_json(['success' => false, 'message' => 'Invalid ID'], 422);
    }

    $stmt = $conn->prepare("DELETE FROM archived_customers WHERE ID=?");
    $stmt->bind_param("i", $id);

    if (!$stmt->execute()) {
        send_json(['success' => false, 'message' => $stmt->error], 500);
    }

    send_json(['success' => true]);
}

send_json(['success' => false, 'message' => 'Invalid request'], 400);