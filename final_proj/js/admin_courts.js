// js/admin_courts.js
document.addEventListener("DOMContentLoaded", () => {
    fetch("Manage_Courts.php?api=1")
        .then(r => r.json())
        .then(data => {
            const body = document.getElementById("courtsTableBody");
            const list = data.courts || [];
            body.innerHTML = list.length === 0
                ? `<tr><td colspan="7" class="text-center py-3 text-muted">No courts found.</td></tr>`
                : list.map(c => `
                    <tr>
                        <td>${c.court_id}</td>
                        <td class="fw-bold">${escapeHtml(c.court_name)}</td>
                        <td>${escapeHtml(c.venue_name)}</td>
                        <td>${escapeHtml(c.sport_type)}</td>
                        <td>&#8369;${Number(c.hourly_rate).toFixed(2)} / &#8369;${Number(c.peak_rate || c.hourly_rate).toFixed(2)}</td>
                        <td><span class="badge bg-success">${escapeHtml(c.status)}</span></td>
                        <td>
                            <button class="btn btn-primary btn-sm edit-court-btn"
                                data-id="${c.court_id}" data-venue="${c.venue_id}" data-name="${escapeHtml(c.court_name)}"
                                data-sport="${escapeHtml(c.sport_type)}" data-rate="${c.hourly_rate}" data-peak="${c.peak_rate || c.hourly_rate}"
                                data-status="${escapeHtml(c.status)}">Edit</button>
                            <form action="Manage_Courts.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this court?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="court_id" value="${c.court_id}">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>`).join("");

            document.querySelectorAll(".edit-court-btn").forEach(btn => {
                btn.addEventListener("click", () => {
                    document.getElementById("editCourtId").value = btn.dataset.id;
                    document.getElementById("editVenueId").value = btn.dataset.venue;
                    document.getElementById("editCourtName").value = btn.dataset.name;
                    document.getElementById("editSportType").value = btn.dataset.sport;
                    document.getElementById("editHourlyRate").value = btn.dataset.rate;
                    document.getElementById("editPeakRate").value = btn.dataset.peak;
                    document.getElementById("editCourtStatus").value = btn.dataset.status;
                    new bootstrap.Modal(document.getElementById("editCourtModal")).show();
                });
            });
        });
});
