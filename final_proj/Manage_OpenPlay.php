<?php
require_once 'db.php';
requireLogin('admin');

if (isset($_GET['api'])) {
    if (isset($_GET['participants_for'])) {
        $sid = (int)$_GET['participants_for'];
        $pSql = "SELECT op.participant_id, op.booking_ref, op.slots_reserved, op.guest_names, op.skill_preference, op.status, u.username, p.first_name, p.last_name
                 FROM OpenPlayParticipants op
                 INNER JOIN Users u ON op.user_id = u.user_id
                 LEFT JOIN UserProfiles p ON u.user_id = p.user_id
                 WHERE op.session_id = ? AND op.status = 'Joined'";
        $pStmt = sqlsrv_query($conn, $pSql, [$sid]);
        $list = [];
        if ($pStmt) {
            while ($row = sqlsrv_fetch_array($pStmt, SQLSRV_FETCH_ASSOC)) {
                $list[] = $row;
            }
        }
        jsonResponse(['participants' => $list]);
    }

    $sql = "SELECT s.session_id, s.court_id, s.title, s.session_type, s.session_date, s.start_time, s.end_time, s.max_capacity, s.price_per_slot, s.status,
                   c.court_name, v.venue_name,
                   ISNULL((SELECT SUM(slots_reserved) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id AND p.status = 'Joined'), 0) AS joined_slots
            FROM OpenPlaySessions s
            INNER JOIN Courts c ON s.court_id = c.court_id
            INNER JOIN Venues v ON c.venue_id = v.venue_id
            ORDER BY s.session_date DESC, s.start_time ASC";
    $stmt = sqlsrv_query($conn, $sql);
    $sessions = [];
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $row['session_date'] = formatSqlDate($row['session_date']);
            $row['start_time']   = formatSqlTime($row['start_time']);
            $row['end_time']     = formatSqlTime($row['end_time']);
            $sessions[] = $row;
        }
    }
    jsonResponse(['sessions' => $sessions]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $sessionId = (int)($_POST['session_id'] ?? 0);
    $courtId   = (int)($_POST['court_id'] ?? 0);
    $title     = trim($_POST['title'] ?? '');
    $type      = trim($_POST['session_type'] ?? 'Casual');
    $date      = $_POST['session_date'] ?? '';
    $start     = $_POST['start_time'] ?? '';
    $end       = $_POST['end_time'] ?? '';
    $cap       = (int)($_POST['max_capacity'] ?? 16);
    $price     = (float)($_POST['price_per_slot'] ?? 200);

    if ($action === 'create' && $courtId > 0 && $title !== '') {
        sqlsrv_query($conn, "INSERT INTO OpenPlaySessions (court_id, title, session_type, session_date, start_time, end_time, max_capacity, price_per_slot, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Open', GETDATE())", [$courtId, $title, $type, $date, $start, $end, $cap, $price]);
        header("Location: Manage_OpenPlay.html?success=Open+Play+session+created");
        exit;
    }
    if ($action === 'update' && $sessionId > 0) {
        sqlsrv_query($conn, "UPDATE OpenPlaySessions SET court_id = ?, title = ?, session_type = ?, session_date = ?, start_time = ?, end_time = ?, max_capacity = ?, price_per_slot = ? WHERE session_id = ?", [$courtId, $title, $type, $date, $start, $end, $cap, $price, $sessionId]);
        header("Location: Manage_OpenPlay.html?success=Open+Play+session+updated");
        exit;
    }
    if ($action === 'delete' && $sessionId > 0) {
        sqlsrv_query($conn, "DELETE FROM OpenPlayParticipants WHERE session_id = ?", [$sessionId]);
        sqlsrv_query($conn, "DELETE FROM OpenPlaySessions WHERE session_id = ?", [$sessionId]);
        header("Location: Manage_OpenPlay.html?success=Session+deleted");
        exit;
    }
    if ($action === 'remove_participant') {
        $partId = (int)($_POST['participant_id'] ?? 0);
        sqlsrv_query($conn, "UPDATE OpenPlayParticipants SET status = 'Removed' WHERE participant_id = ?", [$partId]);
        header("Location: Manage_OpenPlay.html?success=Participant+removed");
        exit;
    }
}
?>
