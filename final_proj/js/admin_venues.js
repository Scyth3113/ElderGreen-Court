// js/admin_venues.js
document.addEventListener("DOMContentLoaded", () => {
    fetch("Manage_Venues.php?api=1")
        .then(r => r.json())
        .then(data => {
            const body = document.getElementById("venuesTableBody");
            const list = data.venues || [];
            body.innerHTML = list.length === 0
                ? `<tr><td colspan="6" class="text-center py-3 text-muted">No venues registered.</td></tr>`
                : list.map(v => `
                    <tr>
                        <td>${v.venue_id}</td>
                        <td class="fw-bold">${escapeHtml(v.venue_name)}</td>
                        <td>${escapeHtml(v.location)}</td>
                        <td>${escapeHtml(v.contact_number || "-")}</td>
                        <td>${v.courts_count}</td>
                        <td>
                            <button class="btn btn-primary btn-sm edit-venue-btn"
                                data-id="${v.venue_id}" data-name="${escapeHtml(v.venue_name)}"
                                data-loc="${escapeHtml(v.location)}" data-contact="${escapeHtml(v.contact_number || "")}">Edit</button>
                            <form action="Manage_Venues.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this venue?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="venue_id" value="${v.venue_id}">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>`).join("");

            document.querySelectorAll(".edit-venue-btn").forEach(btn => {
                btn.addEventListener("click", () => {
                    document.getElementById("editVenueId").value = btn.dataset.id;
                    document.getElementById("editVenueName").value = btn.dataset.name;
                    document.getElementById("editVenueLocation").value = btn.dataset.loc;
                    document.getElementById("editVenueContact").value = btn.dataset.contact;
                    new bootstrap.Modal(document.getElementById("editVenueModal")).show();
                });
            });
        });
});
