<?php
require_once 'db.php';
requireLogin('admin');

if (isset($_GET['api'])) {
    $sql = "SELECT r.reservation_id, r.booking_ref, r.reservation_date, r.start_time, r.end_time, r.total_amount, r.status,
                   u.username, p.first_name, p.last_name, c.court_name, v.venue_name, pay.payment_method, pay.payment_status
            FROM CourtReservations r
            INNER JOIN Users u ON r.user_id = u.user_id
            LEFT JOIN UserProfiles p ON u.user_id = p.user_id
            INNER JOIN Courts c ON r.court_id = c.court_id
            INNER JOIN Venues v ON c.venue_id = v.venue_id
            LEFT JOIN Payments pay ON pay.booking_type = 'CourtReservation' AND pay.reference_id = r.reservation_id
            ORDER BY r.reservation_date DESC, r.start_time DESC";
    $stmt = sqlsrv_query($conn, $sql);
    $bookings = [];
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $row['reservation_date'] = formatSqlDate($row['reservation_date']);
            $row['start_time']       = formatSqlTime($row['start_time']);
            $row['end_time']         = formatSqlTime($row['end_time']);
            $bookings[] = $row;
        }
    }
    jsonResponse(['bookings' => $bookings]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resId  = (int)($_POST['reservation_id'] ?? 0);
    $status = trim($_POST['status'] ?? '');

    if ($resId > 0 && in_array($status, ['Confirmed', 'Rejected', 'Cancelled'], true)) {
        sqlsrv_query($conn, "UPDATE CourtReservations SET status = ? WHERE reservation_id = ?", [$status, $resId]);
        if ($status === 'Rejected' || $status === 'Cancelled') {
            sqlsrv_query($conn, "UPDATE Payments SET payment_status = 'Refunded' WHERE booking_type = 'CourtReservation' AND reference_id = ?", [$resId]);
        }
        header("Location: Manage_Bookings.html?success=Booking+status+updated+to+" . urlencode($status));
        exit;
    }
}
?>
