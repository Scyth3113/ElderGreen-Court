<?php
require_once 'db.php';
requireLogin('admin');

if (isset($_GET['api'])) {
    $venuesCount = (int)sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS c FROM Venues"), SQLSRV_FETCH_ASSOC)['c'];
    $courtsCount = (int)sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS c FROM Courts"), SQLSRV_FETCH_ASSOC)['c'];
    $availCount  = (int)sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS c FROM Courts WHERE status = 'Available'"), SQLSRV_FETCH_ASSOC)['c'];
    $bookCount   = (int)sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS c FROM CourtReservations WHERE status IN ('Pending','Confirmed')"), SQLSRV_FETCH_ASSOC)['c'];
    $pendCount   = (int)sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS c FROM CourtReservations WHERE status = 'Pending'"), SQLSRV_FETCH_ASSOC)['c'];
    $usersCount  = (int)sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS c FROM Users WHERE role = 'player'"), SQLSRV_FETCH_ASSOC)['c'];

    $recent = [];
    $rSql = "SELECT TOP 10 r.booking_ref, r.reservation_date, r.start_time, r.end_time, r.status,
                    u.username, c.court_name, v.venue_name
             FROM CourtReservations r
             INNER JOIN Users u ON r.user_id = u.user_id
             INNER JOIN Courts c ON r.court_id = c.court_id
             INNER JOIN Venues v ON c.venue_id = v.venue_id
             ORDER BY r.created_at DESC";
    $rStmt = sqlsrv_query($conn, $rSql);
    if ($rStmt) {
        while ($row = sqlsrv_fetch_array($rStmt, SQLSRV_FETCH_ASSOC)) {
            $row['reservation_date'] = formatSqlDate($row['reservation_date']);
            $row['start_time']       = formatSqlTime($row['start_time']);
            $row['end_time']         = formatSqlTime($row['end_time']);
            $recent[] = $row;
        }
    }

    jsonResponse([
        'stats' => [
            'venues'           => $venuesCount,
            'courts'           => $courtsCount,
            'available_courts' => $availCount,
            'active_bookings'  => $bookCount,
            'pending_bookings' => $pendCount,
            'players'          => $usersCount
        ],
        'recent_bookings' => $recent
    ]);
}
header("Location: Admin_DashBoard.html");
exit;
?>
