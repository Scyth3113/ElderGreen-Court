// js/admin_bookings.js
document.addEventListener("DOMContentLoaded", () => {
    fetch("Manage_Bookings.php?api=1")
        .then(r => r.json())
        .then(data => {
            const body = document.getElementById("adminBookingsBody");
            const list = data.bookings || [];
            body.innerHTML = list.length === 0
                ? `<tr><td colspan="8" class="text-center py-3 text-muted">No bookings found.</td></tr>`
                : list.map(b => `
                    <tr>
                        <td class="fw-bold">${escapeHtml(b.booking_ref)}</td>
                        <td>${escapeHtml(b.first_name || b.username)}</td>
                        <td>${escapeHtml(b.venue_name)} - ${escapeHtml(b.court_name)}</td>
                        <td>${escapeHtml(b.reservation_date)}</td>
                        <td>${escapeHtml(b.start_time)} - ${escapeHtml(b.end_time)}</td>
                        <td>&#8369;${Number(b.total_amount).toFixed(2)} (${escapeHtml(b.payment_method || "Paid")})</td>
                        <td><span class="badge bg-success">${escapeHtml(b.status)}</span></td>
                        <td>
                            <form action="Manage_Bookings.php" method="POST" class="d-inline">
                                <input type="hidden" name="reservation_id" value="${b.reservation_id}">
                                <button name="status" value="Confirmed" class="btn btn-success btn-sm">Confirm</button>
                                <button name="status" value="Cancelled" class="btn btn-danger btn-sm">Cancel</button>
                            </form>
                        </td>
                    </tr>`).join("");
        });
});
