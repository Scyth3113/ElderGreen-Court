<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginId  = trim($_POST['login_id'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($loginId === '' || $password === '') {
        header("Location: Login.html?error=Please+enter+your+credentials");
        exit;
    }

    $sql = "SELECT u.user_id, u.username, u.email, u.password_hash, u.role, p.first_name, p.last_name
            FROM Users u
            LEFT JOIN UserProfiles p ON u.user_id = p.user_id
            WHERE u.username = ? OR u.email = ?";
    $stmt = sqlsrv_query($conn, $sql, [$loginId, $loginId]);

    if ($stmt && ($user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC))) {
        if (password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int)$user['user_id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['full_name'] = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: $user['username'];

            if ($user['role'] === 'admin') {
                header("Location: Admin_DashBoard.html");
            } else {
                header("Location: User_Home.html");
            }
            exit;
        }
    }

    header("Location: Login.html?error=Invalid+username/email+or+password");
    exit;
}

header("Location: Login.html");
exit;
?>
