<?php
require_once 'db.php';
requireLogin();

if (isset($_GET['api'])) {
    $venueId = $_GET['venue_id'] ?? 'all';
    $date    = trim($_GET['session_date'] ?? '');

    $sql = "SELECT s.session_id, s.title, s.session_type, s.session_date, s.start_time, s.end_time, s.max_capacity, s.price_per_slot, s.status,
                   c.court_name, v.venue_id, v.venue_name, v.location,
                   ISNULL((SELECT SUM(slots_reserved) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id AND p.status = 'Joined'), 0) AS joined_slots
            FROM OpenPlaySessions s
            INNER JOIN Courts c ON s.court_id = c.court_id
            INNER JOIN Venues v ON c.venue_id = v.venue_id
            WHERE s.session_type = 'Mixed Doubles' AND s.status = 'Open'";
    $params = [];

    if ($venueId !== 'all' && is_numeric($venueId)) {
        $sql .= " AND v.venue_id = ?";
        $params[] = (int)$venueId;
    }
    if ($date !== '') {
        $sql .= " AND s.session_date = ?";
        $params[] = $date;
    }
    $sql .= " ORDER BY s.session_date ASC, s.start_time ASC";

    $stmt = sqlsrv_query($conn, $sql, $params);
    $sessions = [];
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $row['session_date'] = formatSqlDate($row['session_date']);
            $row['start_time']   = formatSqlTime($row['start_time']);
            $row['end_time']     = formatSqlTime($row['end_time']);
            $row['slots_left']   = max(0, (int)$row['max_capacity'] - (int)$row['joined_slots']);
            $sessions[] = $row;
        }
    }
    jsonResponse(['sessions' => $sessions]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId    = (int)$_SESSION['user_id'];
    $sessionId = (int)($_POST['session_id'] ?? 0);
    $slots     = max(1, (int)($_POST['slots_reserved'] ?? 1));
    $guests    = trim($_POST['guest_names'] ?? '');
    $skill     = trim($_POST['skill_level'] ?? 'Intermediate');
    $method    = trim($_POST['payment_method'] ?? 'GCash (Simulated)');

    $sStmt = sqlsrv_query($conn, "SELECT max_capacity, price_per_slot FROM OpenPlaySessions WHERE session_id = ? AND status = 'Open'", [$sessionId]);
    $sess  = $sStmt ? sqlsrv_fetch_array($sStmt, SQLSRV_FETCH_ASSOC) : null;
    if (!$sess) {
        header("Location: Join_Mixed.html?error=Session+not+available");
        exit;
    }

    $cStmt = sqlsrv_query($conn, "SELECT ISNULL(SUM(slots_reserved), 0) AS taken FROM OpenPlayParticipants WHERE session_id = ? AND status = 'Joined'", [$sessionId]);
    $taken = $cStmt ? (int)sqlsrv_fetch_array($cStmt, SQLSRV_FETCH_ASSOC)['taken'] : 0;

    if ($taken + $slots > (int)$sess['max_capacity']) {
        header("Location: Join_Mixed.html?error=Not+enough+slots+remaining");
        exit;
    }

    $totalAmount = (float)$sess['price_per_slot'] * $slots;
    $bookingRef  = 'MXD-' . strtoupper(substr(uniqid(), -6));

    $insSql = "INSERT INTO OpenPlayParticipants (booking_ref, session_id, user_id, slots_reserved, guest_names, skill_preference, total_amount, status, joined_at)
               OUTPUT INSERTED.participant_id
               VALUES (?, ?, ?, ?, ?, ?, ?, 'Joined', GETDATE())";
    $insStmt = sqlsrv_query($conn, $insSql, [$bookingRef, $sessionId, $userId, $slots, $guests, $skill, $totalAmount]);

    if ($insStmt && ($pRow = sqlsrv_fetch_array($insStmt, SQLSRV_FETCH_ASSOC))) {
        $partId = (int)$pRow['participant_id'];
        $receiptNo = 'RCP-' . date('Ymd') . '-' . rand(1000, 9999);
        sqlsrv_query($conn, "INSERT INTO Payments (receipt_no, user_id, booking_type, reference_id, amount, payment_method, payment_status, paid_at) VALUES (?, ?, 'OpenPlay', ?, ?, ?, 'Paid', GETDATE())", [$receiptNo, $userId, $partId, $totalAmount, $method]);

        header("Location: Booking.html?success=Reserved+Mixed+Doubles!+Ref:+" . urlencode($bookingRef));
        exit;
    }

    header("Location: Join_Mixed.html?error=Unable+to+join+session");
    exit;
}
?>
