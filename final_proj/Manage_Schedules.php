<?php
require_once 'db.php';
requireLogin('admin');

if (isset($_GET['api'])) {
    $sql = "SELECT s.schedule_id, s.court_id, s.schedule_date, s.start_time, s.end_time, s.status, s.reason,
                   c.court_name, v.venue_name
            FROM CourtSchedules s
            INNER JOIN Courts c ON s.court_id = c.court_id
            INNER JOIN Venues v ON c.venue_id = v.venue_id
            ORDER BY s.schedule_date DESC, s.start_time ASC";
    $stmt = sqlsrv_query($conn, $sql);
    $schedules = [];
    if ($stmt) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $row['schedule_date'] = formatSqlDate($row['schedule_date']);
            $row['start_time']    = formatSqlTime($row['start_time']);
            $row['end_time']      = formatSqlTime($row['end_time']);
            $schedules[] = $row;
        }
    }
    jsonResponse(['schedules' => $schedules]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $courtId = (int)($_POST['court_id'] ?? 0);
        $date    = $_POST['schedule_date'] ?? '';
        $start   = $_POST['start_time'] ?? '';
        $end     = $_POST['end_time'] ?? '';
        $status  = trim($_POST['status'] ?? 'Maintenance');
        $reason  = trim($_POST['reason'] ?? '');

        if ($courtId > 0 && $date !== '') {
            sqlsrv_query($conn, "INSERT INTO CourtSchedules (court_id, schedule_date, start_time, end_time, status, reason, created_at) VALUES (?, ?, ?, ?, ?, ?, GETDATE())", [$courtId, $date, $start, $end, $status, $reason]);
            header("Location: Manage_Schedules.html?success=Schedule+saved");
            exit;
        }
    }
    if ($action === 'delete') {
        $schedId = (int)($_POST['schedule_id'] ?? 0);
        sqlsrv_query($conn, "DELETE FROM CourtSchedules WHERE schedule_id = ?", [$schedId]);
        header("Location: Manage_Schedules.html?success=Schedule+removed");
        exit;
    }
}
?>
