<?php
require_once 'db.php';
requireLogin();
$userId = (int)$_SESSION['user_id'];

if (isset($_GET['api'])) {
    $sql = "SELECT u.user_id, u.username, u.email, u.role,
                   p.first_name, p.last_name, p.phone, p.preferred_venue_id, p.preferred_sport, p.skill_level, p.bio, p.avatar_path
            FROM Users u
            LEFT JOIN UserProfiles p ON u.user_id = p.user_id
            WHERE u.user_id = ?";
    $stmt = sqlsrv_query($conn, $sql, [$userId]);
    $profile = $stmt ? sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC) : [];
    jsonResponse(['profile' => $profile]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $venueId   = ($_POST['preferred_venue_id'] ?? '') !== '' ? (int)$_POST['preferred_venue_id'] : null;
    $sport     = trim($_POST['preferred_sport'] ?? 'Pickleball');
    $skill     = trim($_POST['skill_level'] ?? 'Intermediate');
    $bio       = trim($_POST['bio'] ?? '');

    if ($email !== '') {
        sqlsrv_query($conn, "UPDATE Users SET email = ? WHERE user_id = ?", [$email, $userId]);
    }

    $avatarSql = "";
    $params = [$firstName, $lastName, $phone, $venueId, $sport, $skill, $bio];

    if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $dest = "images/avatar_" . $userId . "_" . time() . "." . $ext;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                $avatarSql = ", avatar_path = ?";
                $params[] = $dest;
            }
        }
    }

    $params[] = $userId;
    $updSql = "UPDATE UserProfiles
               SET first_name = ?, last_name = ?, phone = ?, preferred_venue_id = ?, preferred_sport = ?, skill_level = ?, bio = ?, updated_at = GETDATE()
               $avatarSql
               WHERE user_id = ?";
    sqlsrv_query($conn, $updSql, $params);
    $_SESSION['full_name'] = trim($firstName . ' ' . $lastName);

    header("Location: User_profile.html?success=Profile+updated+successfully");
    exit;
}
?>
