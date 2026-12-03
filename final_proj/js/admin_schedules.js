// js/admin_schedules.js
document.addEventListener("DOMContentLoaded", () => {
    fetch("Home.php?api=1")
        .then(r => r.json())
        .then(d => {
            const sel = document.getElementById("scheduleCourtSelect");
            if (sel) {
                sel.innerHTML = (d.courts || []).map(c =>
                    `<option value="${c.court_id}">${escapeHtml(c.venue_name)} - ${escapeHtml(c.court_name)}</option>`
                ).join("");
            }
        });

    fetch("Manage_Schedules.php?api=1")
        .then(r => r.json())
        .then(data => {
            const body = document.getElementById("schedulesTableBody");
            const list = data.schedules || [];
            body.innerHTML = list.length === 0
                ? `<tr><td colspan="7" class="text-center py-3 text-muted">No custom schedules or maintenance blocks configured.</td></tr>`
                : list.map(s => `
                    <tr>
                        <td>${escapeHtml(s.venue_name)} - ${escapeHtml(s.court_name)}</td>
                        <td>${escapeHtml(s.schedule_date)}</td>
                        <td>${escapeHtml(s.start_time)}</td>
                        <td>${escapeHtml(s.end_time)}</td>
                        <td><span class="badge bg-warning text-dark">${escapeHtml(s.status)}</span></td>
                        <td>${escapeHtml(s.reason || "-")}</td>
                        <td>
                            <form action="Manage_Schedules.php" method="POST" class="d-inline">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="schedule_id" value="${s.schedule_id}">
                                <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                            </form>
                        </td>
                    </tr>`).join("");
        });
});
