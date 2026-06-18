<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_json_request() {
    $acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xRequestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
    $uri = $_SERVER['REQUEST_URI'] ?? '';

    return $xRequestedWith === 'xmlhttprequest'
        || stripos($acceptHeader, 'application/json') !== false
        || stripos($uri, '/api/') !== false;
}

function send_json_error($message = 'Authentication required', $status = 401) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    echo json_encode(['success' => false, 'message' => $message]);
    exit();
}

/*
|-------------------------------------------------
| REQUIRE LOGIN
|-------------------------------------------------
*/
function requireLogin() {
    if (!isset($_SESSION['loggedInUser'])) {
        if (is_json_request()) {
            send_json_error('Authentication required', 401);
        }
        header("Location: ../Login/login.php");
        exit();
    }
}

/*
|-------------------------------------------------
| REQUIRE ROLE (OWNER / ADMIN / ANY ROLE)
|-------------------------------------------------
*/
function requireRole($allowedRoles = []) {
    if (!isset($_SESSION['role'])) {
        if (is_json_request()) {
            send_json_error('Authentication required', 401);
        }
        header("Location: ../Login/login.php");
        exit();
    }

    if (!empty($allowedRoles) && !in_array($_SESSION['role'], $allowedRoles)) {
        if (is_json_request()) {
            send_json_error('Unauthorized', 403);
        }
        header("Location: ../unauthorized.php");
        exit();
    }
}
?>