<?php
require 'C:/XAMPP/htdocs/EME/config/db.php';
$stmt = $conn->prepare('SELECT ID, Email, Password FROM admin_accounts WHERE Email = ? LIMIT 1');
$email = 'admin@palaggroup.local';
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    echo 'OK|' . $row['Email'] . '|' . $row['Password'] . "\n";
} else {
    echo 'NOUSER';
}
