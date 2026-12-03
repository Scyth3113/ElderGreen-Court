<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $city      = trim($_POST['city'] ?? '');
    $state     = trim($_POST['state'] ?? '');
    $zip       = trim($_POST['zip_code'] ?? '');

    if ($firstName === '' || $lastName === '' || $username === '' || $email === '' || strlen($password) < 6) {
        header("Location: SignIn.html?error=Please+fill+all+required+fields+(min+6-char+password)");
        exit;
    }

    $checkStmt = sqlsrv_query($conn, "SELECT user_id FROM Users WHERE username = ? OR email = ?", [$username, $email]);
    if ($checkStmt && sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC)) {
        header("Location: SignIn.html?error=Username+or+email+is+already+registered");
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insertUser = "INSERT INTO Users (username, email, password_hash, role, created_at)
                   OUTPUT INSERTED.user_id
                   VALUES (?, ?, ?, 'player', GETDATE())";
    $uStmt = sqlsrv_query($conn, $insertUser, [$username, $email, $hash]);

    if ($uStmt && ($row = sqlsrv_fetch_array($uStmt, SQLSRV_FETCH_ASSOC))) {
        $userId = (int)$row['user_id'];
        $insertProfile = "INSERT INTO UserProfiles (user_id, first_name, last_name, city, state_province, zip_code, preferred_sport, skill_level, avatar_path, updated_at)
                          VALUES (?, ?, ?, ?, ?, ?, 'Pickleball', 'Intermediate', 'images/default_avatar.svg', GETDATE())";
        sqlsrv_query($conn, $insertProfile, [$userId, $firstName, $lastName, $city, $state, $zip]);

        header("Location: Login.html?success=Account+created!+Please+log+in.");
        exit;
    }

    header("Location: SignIn.html?error=Registration+failed.+Please+try+again.");
    exit;
}

header("Location: SignIn.html");
exit;
?>
