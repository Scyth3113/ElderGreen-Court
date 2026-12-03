<?php
require_once 'db.php';

if (isset($_GET['api'])) {
    $venues = [];
    $stmt = sqlsrv_query($conn, "SELECT venue_id, venue_name, location, contact_number FROM Venues ORDER BY venue_id ASC");
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $venues[] = $row;
        }
    }

    $rates = [];
    $rateSql = "SELECT c.court_id, c.court_name, c.sport_type, c.hourly_rate, c.peak_rate, c.status, v.venue_id, v.venue_name, v.location
                FROM Courts c
                INNER JOIN Venues v ON c.venue_id = v.venue_id
                ORDER BY v.venue_id ASC, c.court_name ASC";
    $rStmt = sqlsrv_query($conn, $rateSql);
    if ($rStmt) {
        while ($row = sqlsrv_fetch_array($rStmt, SQLSRV_FETCH_ASSOC)) {
            $rates[] = $row;
        }
    }

    jsonResponse([
        'csrf_token' => getCsrfToken(),
        'logged_in'  => !empty($_SESSION['user_id']),
        'role'       => $_SESSION['role'] ?? null,
        'username'   => $_SESSION['username'] ?? null,
        'full_name'  => $_SESSION['full_name'] ?? null,
        'venues'     => $venues,
        'courts'     => $rates
    ]);
}

if (!empty($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header("Location: Admin_DashBoard.html");
    } else {
        header("Location: User_Home.html");
    }
    exit;
}

header("Location: Home.html");
exit;
?>
