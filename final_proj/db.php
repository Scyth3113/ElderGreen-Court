<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$serverName = "MSI\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSUD",
    "CharacterSet" => "UTF-8"
];

$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    if (isset($_GET['api'])) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed', 'details' => sqlsrv_errors()]);
        exit;
    }
    die("MSSQL Connection Failed: " . print_r(sqlsrv_errors(), true));
}

function getCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

function jsonResponse($data, $status = 200) {
    header('Content-Type: application/json');
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function requireLogin($role = null) {
    if (empty($_SESSION['user_id'])) {
        if (isset($_GET['api'])) {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        header("Location: Login.html?error=login_required");
        exit;
    }
    if ($role !== null && ($_SESSION['role'] ?? '') !== $role) {
        if (isset($_GET['api'])) {
            jsonResponse(['error' => 'Forbidden'], 403);
        }
        header("Location: Login.html?error=access_denied");
        exit;
    }
}

function formatSqlDate($val) {
    if ($val instanceof DateTime) {
        return $val->format('Y-m-d');
    }
    return (string)$val;
}

function formatSqlTime($val) {
    if ($val instanceof DateTime) {
        return $val->format('H:i');
    }
    return substr((string)$val, 0, 5);
}
?>
