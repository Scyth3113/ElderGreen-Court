// js/admin_dashboard.js
document.addEventListener("DOMContentLoaded", () => {
    fetch("Admin_DashBoard.php?api=1")
        .then(r => r.json())
        .then(data => {
            const s = data.stats || {};
            document.getElementById("statCourts").textContent = s.courts ?? 0;
            document.getElementById("statVenuesSub").textContent = `${s.venues ?? 0} venues`;
            document.getElementById("statAvailableCourts").textContent = s.available_courts ?? 0;
            document.getElementById("statBookings").textContent = s.active_bookings ?? 0;
            document.getElementById("statPendingSub").textContent = `${s.pending_bookings ?? 0} pending review`;
            document.getElementById("statUsers").textContent = s.players ?? 0;

            const body = document.getElementById("recentBookingsBody");
            const list = data.recent_bookings || [];
            body.innerHTML = list.length === 0
                ? `<tr><td colspan="6" class="text-center text-muted py-3">No recent reservations.</td></tr>`
                : list.map(r => `
                    <tr>
                        <td>${escapeHtml(r.booking_ref)}</td>
                        <td>${escapeHtml(r.username)}</td>
                        <td>${escapeHtml(r.venue_name)} - ${escapeHtml(r.court_name)}</td>
                        <td>${escapeHtml(r.reservation_date)}</td>
                        <td>${escapeHtml(r.start_time)} - ${escapeHtml(r.end_time)}</td>
                        <td><span class="badge bg-success">${escapeHtml(r.status)}</span></td>
                    </tr>`).join("");
        });
});
