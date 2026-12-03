<?php
require_once 'db.php';
requireLogin('admin');

if (isset($_GET['api'])) {
    $sql = "SELECT v.venue_id, v.venue_name, v.location, v.contact_number,
                   (SELECT COUNT(*) FROM Courts c WHERE c.venue_id = v.venue_id) AS courts_count
            FROM Venues v ORDER BY v.venue_id ASC";
    $stmt = sqlsrv_query($conn, $sql);
    $venues = [];
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $venues[] = $row;
        }
    }
    jsonResponse(['venues' => $venues]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $venueId = (int)($_POST['venue_id'] ?? 0);
    $name    = trim($_POST['venue_name'] ?? '');
    $loc     = trim($_POST['location'] ?? '');
    $contact = trim($_POST['contact_number'] ?? '');

    if ($action === 'create' && $name !== '') {
        sqlsrv_query($conn, "INSERT INTO Venues (venue_name, location, contact_number, created_at) VALUES (?, ?, ?, GETDATE())", [$name, $loc, $contact]);
        header("Location: Manage_Venues.html?success=Venue+added");
        exit;
    }
    if ($action === 'update' && $venueId > 0) {
        sqlsrv_query($conn, "UPDATE Venues SET venue_name = ?, location = ?, contact_number = ? WHERE venue_id = ?", [$name, $loc, $contact, $venueId]);
        header("Location: Manage_Venues.html?success=Venue+updated");
        exit;
    }
    if ($action === 'delete' && $venueId > 0) {
        sqlsrv_query($conn, "DELETE FROM Venues WHERE venue_id = ?", [$venueId]);
        header("Location: Manage_Venues.html?success=Venue+deleted");
        exit;
    }
}
?>
