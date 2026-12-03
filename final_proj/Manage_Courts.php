<?php
require_once 'db.php';
requireLogin('admin');

if (isset($_GET['api'])) {
    $sql = "SELECT c.court_id, c.venue_id, c.court_name, c.sport_type, c.hourly_rate, c.peak_rate, c.status, v.venue_name
            FROM Courts c
            INNER JOIN Venues v ON c.venue_id = v.venue_id
            ORDER BY v.venue_id ASC, c.court_name ASC";
    $stmt = sqlsrv_query($conn, $sql);
    $courts = [];
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $courts[] = $row;
        }
    }
    jsonResponse(['courts' => $courts]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $courtId = (int)($_POST['court_id'] ?? 0);
    $venueId = (int)($_POST['venue_id'] ?? 0);
    $name    = trim($_POST['court_name'] ?? '');
    $sport   = trim($_POST['sport_type'] ?? 'Pickleball');
    $rate    = (float)($_POST['hourly_rate'] ?? 0);
    $peak    = (float)($_POST['peak_rate'] ?? $rate);
    $status  = trim($_POST['status'] ?? 'Available');

    if ($action === 'create' && $venueId > 0 && $name !== '') {
        sqlsrv_query($conn, "INSERT INTO Courts (venue_id, court_name, sport_type, hourly_rate, peak_rate, status, created_at) VALUES (?, ?, ?, ?, ?, ?, GETDATE())", [$venueId, $name, $sport, $rate, $peak, $status]);
        header("Location: Manage_Courts.html?success=Court+added");
        exit;
    }
    if ($action === 'update' && $courtId > 0) {
        sqlsrv_query($conn, "UPDATE Courts SET venue_id = ?, court_name = ?, sport_type = ?, hourly_rate = ?, peak_rate = ?, status = ? WHERE court_id = ?", [$venueId, $name, $sport, $rate, $peak, $status, $courtId]);
        header("Location: Manage_Courts.html?success=Court+updated");
        exit;
    }
    if ($action === 'delete' && $courtId > 0) {
        sqlsrv_query($conn, "DELETE FROM Courts WHERE court_id = ?", [$courtId]);
        header("Location: Manage_Courts.html?success=Court+deleted");
        exit;
    }
}
?>
