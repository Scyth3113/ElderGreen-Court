<?php
require_once 'db.php';
requireLogin();

if (isset($_GET['api'])) {
    $venueId = $_GET['venue_id'] ?? 'all';
    $search  = trim($_GET['court_search'] ?? '');
    $date    = $_GET['booking_date'] ?? date('Y-m-d');

    $sql = "SELECT c.court_id, c.venue_id, c.court_name, c.sport_type, c.hourly_rate, c.peak_rate, c.status, v.venue_name, v.location
            FROM Courts c
            INNER JOIN Venues v ON c.venue_id = v.venue_id
            WHERE 1=1";
    $params = [];

    if ($venueId !== 'all' && is_numeric($venueId)) {
        $sql .= " AND c.venue_id = ?";
        $params[] = (int)$venueId;
    }
    if ($search !== '') {
        $sql .= " AND c.court_name LIKE ?";
        $params[] = '%' . $search . '%';
    }
    $sql .= " ORDER BY v.venue_id ASC, c.court_name ASC";

    $stmt = sqlsrv_query($conn, $sql, $params);
    $courts = [];

    if ($stmt) {
        while ($c = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $courtId = (int)$c['court_id'];

            // Fetch existing reservations on that date
            $bookedHours = [];
            $rStmt = sqlsrv_query($conn, "SELECT start_time, duration_hours FROM CourtReservations WHERE court_id = ? AND reservation_date = ? AND status IN ('Pending','Confirmed')", [$courtId, $date]);
            if ($rStmt) {
                while ($r = sqlsrv_fetch_array($rStmt, SQLSRV_FETCH_ASSOC)) {
                    $startH = (int)substr(formatSqlTime($r['start_time']), 0, 2);
                    $dur = (int)$r['duration_hours'];
                    for ($i = 0; $i < $dur; $i++) {
                        $bookedHours[] = $startH + $i;
                    }
                }
            }

            // Fetch blocked/maintenance hours on that date
            $blockedHours = [];
            $sStmt = sqlsrv_query($conn, "SELECT start_time, end_time, status FROM CourtSchedules WHERE court_id = ? AND schedule_date = ? AND status IN ('Closed','Maintenance')", [$courtId, $date]);
            if ($sStmt) {
                while ($s = sqlsrv_fetch_array($sStmt, SQLSRV_FETCH_ASSOC)) {
                    $sh = (int)substr(formatSqlTime($s['start_time']), 0, 2);
                    $eh = (int)substr(formatSqlTime($s['end_time']), 0, 2);
                    for ($h = $sh; $h < $eh; $h++) {
                        $blockedHours[] = $h;
                    }
                }
            }

            // Also block OpenPlay sessions on that court/date
            $oStmt = sqlsrv_query($conn, "SELECT start_time, end_time FROM OpenPlaySessions WHERE court_id = ? AND session_date = ? AND status = 'Open'", [$courtId, $date]);
            if ($oStmt) {
                while ($o = sqlsrv_fetch_array($oStmt, SQLSRV_FETCH_ASSOC)) {
                    $sh = (int)substr(formatSqlTime($o['start_time']), 0, 2);
                    $eh = (int)substr(formatSqlTime($o['end_time']), 0, 2);
                    for ($h = $sh; $h < $eh; $h++) {
                        $blockedHours[] = $h;
                    }
                }
            }

            $slots = [];
            for ($hour = 6; $hour < 22; $hour++) {
                $timeStr = sprintf("%02d:00", $hour);
                $label   = date("g:i A", strtotime($timeStr));
                $rate    = ($hour >= 16 && !empty($c['peak_rate'])) ? (float)$c['peak_rate'] : (float)$c['hourly_rate'];

                $state = 'available';
                if ($c['status'] !== 'Available' || in_array($hour, $blockedHours, true)) {
                    $state = 'blocked';
                } elseif (in_array($hour, $bookedHours, true)) {
                    $state = 'booked';
                }

                $slots[] = [
                    'time'  => $timeStr,
                    'label' => $label,
                    'rate'  => $rate,
                    'state' => $state
                ];
            }

            $c['slots'] = $slots;
            $courts[] = $c;
        }
    }

    jsonResponse(['date' => $date, 'courts' => $courts]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId   = (int)$_SESSION['user_id'];
    $courtId  = (int)($_POST['court_id'] ?? 0);
    $resDate  = $_POST['reservation_date'] ?? '';
    $startStr = $_POST['start_time'] ?? '';
    $duration = max(1, min(4, (int)($_POST['duration_hours'] ?? 1)));
    $method   = trim($_POST['payment_method'] ?? 'GCash (Simulated)');

    if ($courtId <= 0 || $resDate === '' || $startStr === '') {
        header("Location: Book_Court.html?error=Invalid+booking+details");
        exit;
    }

    $cStmt = sqlsrv_query($conn, "SELECT hourly_rate, peak_rate FROM Courts WHERE court_id = ?", [$courtId]);
    $court = $cStmt ? sqlsrv_fetch_array($cStmt, SQLSRV_FETCH_ASSOC) : null;
    if (!$court) {
        header("Location: Book_Court.html?error=Court+not+found");
        exit;
    }

    $startHour = (int)substr($startStr, 0, 2);
    $endHour   = $startHour + $duration;
    $endStr    = sprintf("%02d:00", $endHour);

    $totalAmount = 0;
    for ($h = $startHour; $h < $endHour; $h++) {
        $totalAmount += ($h >= 16 && !empty($court['peak_rate'])) ? (float)$court['peak_rate'] : (float)$court['hourly_rate'];
    }

    // Conflict check
    $conflictSql = "SELECT reservation_id FROM CourtReservations
                    WHERE court_id = ? AND reservation_date = ? AND status IN ('Pending','Confirmed')
                    AND (start_time < ? AND end_time > ?)";
    $confStmt = sqlsrv_query($conn, $conflictSql, [$courtId, $resDate, $endStr, $startStr]);
    if ($confStmt && sqlsrv_fetch_array($confStmt, SQLSRV_FETCH_ASSOC)) {
        header("Location: Book_Court.html?error=Selected+time+slot+is+already+reserved");
        exit;
    }

    $bookingRef = 'CRT-' . strtoupper(substr(uniqid(), -6));
    $insSql = "INSERT INTO CourtReservations (booking_ref, user_id, court_id, reservation_date, start_time, end_time, duration_hours, total_amount, status, created_at)
               OUTPUT INSERTED.reservation_id
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Confirmed', GETDATE())";
    $insStmt = sqlsrv_query($conn, $insSql, [$bookingRef, $userId, $courtId, $resDate, $startStr, $endStr, $duration, $totalAmount]);

    if ($insStmt && ($resRow = sqlsrv_fetch_array($insStmt, SQLSRV_FETCH_ASSOC))) {
        $resId = (int)$resRow['reservation_id'];
        $receiptNo = 'RCP-' . date('Ymd') . '-' . rand(1000, 9999);
        $paySql = "INSERT INTO Payments (receipt_no, user_id, booking_type, reference_id, amount, payment_method, payment_status, paid_at)
                   VALUES (?, ?, 'CourtReservation', ?, ?, ?, 'Paid', GETDATE())";
        sqlsrv_query($conn, $paySql, [$receiptNo, $userId, $resId, $totalAmount, $method]);

        header("Location: Booking.html?success=Court+reserved!+Reference:+" . urlencode($bookingRef));
        exit;
    }

    header("Location: Book_Court.html?error=Failed+to+complete+reservation");
    exit;
}
?>
