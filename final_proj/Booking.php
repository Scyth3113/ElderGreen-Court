<?php
require_once 'db.php';
requireLogin();
$userId = (int)$_SESSION['user_id'];

if (isset($_GET['api'])) {
    $courts = [];
    $cSql = "SELECT r.reservation_id, r.booking_ref, r.reservation_date, r.start_time, r.end_time, r.duration_hours, r.total_amount, r.status,
                    c.court_name, v.venue_name, v.location, p.receipt_no, p.payment_method
             FROM CourtReservations r
             INNER JOIN Courts c ON r.court_id = c.court_id
             INNER JOIN Venues v ON c.venue_id = v.venue_id
             LEFT JOIN Payments p ON p.booking_type = 'CourtReservation' AND p.reference_id = r.reservation_id
             WHERE r.user_id = ?
             ORDER BY r.reservation_date DESC, r.start_time DESC";
    $cStmt = sqlsrv_query($conn, $cSql, [$userId]);
    if ($cStmt) {
        while ($row = sqlsrv_fetch_array($cStmt, SQLSRV_FETCH_ASSOC)) {
            $row['reservation_date'] = formatSqlDate($row['reservation_date']);
            $row['start_time']       = formatSqlTime($row['start_time']);
            $row['end_time']         = formatSqlTime($row['end_time']);
            $courts[] = $row;
        }
    }

    $openPlays = [];
    $oSql = "SELECT op.participant_id, op.booking_ref, op.slots_reserved, op.guest_names, op.total_amount, op.status,
                    s.title, s.session_type, s.session_date, s.start_time, s.end_time,
                    c.court_name, v.venue_name, p.receipt_no, p.payment_method
             FROM OpenPlayParticipants op
             INNER JOIN OpenPlaySessions s ON op.session_id = s.session_id
             INNER JOIN Courts c ON s.court_id = c.court_id
             INNER JOIN Venues v ON c.venue_id = v.venue_id
             LEFT JOIN Payments p ON p.booking_type = 'OpenPlay' AND p.reference_id = op.participant_id
             WHERE op.user_id = ?
             ORDER BY s.session_date DESC, s.start_time DESC";
    $oStmt = sqlsrv_query($conn, $oSql, [$userId]);
    if ($oStmt) {
        while ($row = sqlsrv_fetch_array($oStmt, SQLSRV_FETCH_ASSOC)) {
            $row['session_date'] = formatSqlDate($row['session_date']);
            $row['start_time']   = formatSqlTime($row['start_time']);
            $row['end_time']     = formatSqlTime($row['end_time']);
            $openPlays[] = $row;
        }
    }

    jsonResponse([
        'court_reservations' => $courts,
        'open_play_bookings' => $openPlays
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $targetId = (int)($_POST['target_id'] ?? 0);

    if ($action === 'cancel_court' && $targetId > 0) {
        sqlsrv_query($conn, "UPDATE CourtReservations SET status = 'Cancelled' WHERE reservation_id = ? AND user_id = ?", [$targetId, $userId]);
        sqlsrv_query($conn, "UPDATE Payments SET payment_status = 'Refunded' WHERE booking_type = 'CourtReservation' AND reference_id = ? AND user_id = ?", [$targetId, $userId]);
        header("Location: Booking.html?success=Court+reservation+cancelled");
        exit;
    }

    if ($action === 'leave_openplay' && $targetId > 0) {
        sqlsrv_query($conn, "UPDATE OpenPlayParticipants SET status = 'Left' WHERE participant_id = ? AND user_id = ?", [$targetId, $userId]);
        sqlsrv_query($conn, "UPDATE Payments SET payment_status = 'Refunded' WHERE booking_type = 'OpenPlay' AND reference_id = ? AND user_id = ?", [$targetId, $userId]);
        header("Location: Booking.html?success=You+have+left+the+Open+Play+session");
        exit;
    }

    header("Location: Booking.html");
    exit;
}
?>
