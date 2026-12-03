// js/admin_openplay.js
document.addEventListener("DOMContentLoaded", () => {
    fetch("Manage_OpenPlay.php?api=1")
        .then(r => r.json())
        .then(data => {
            const body = document.getElementById("openPlayAdminBody");
            const list = data.sessions || [];
            body.innerHTML = list.length === 0
                ? `<tr><td colspan="7" class="text-center py-3 text-muted">No Open Play sessions scheduled.</td></tr>`
                : list.map(s => `
                    <tr>
                        <td class="fw-bold">${escapeHtml(s.title)}</td>
                        <td>${escapeHtml(s.session_type)}</td>
                        <td>${escapeHtml(s.venue_name)} - ${escapeHtml(s.court_name)}</td>
                        <td>${s.session_date} (${s.start_time}-${s.end_time})</td>
                        <td>${s.joined_slots} / ${s.max_capacity}</td>
                        <td>&#8369;${Number(s.price_per_slot).toFixed(2)}</td>
                        <td>
                            <button class="btn btn-info btn-sm text-white roster-btn" data-id="${s.session_id}" data-title="${escapeHtml(s.title)}">Roster</button>
                            <button class="btn btn-primary btn-sm edit-op-btn"
                                data-id="${s.session_id}" data-court="${s.court_id}" data-title="${escapeHtml(s.title)}"
                                data-type="${escapeHtml(s.session_type)}" data-date="${s.session_date}"
                                data-start="${s.start_time}" data-end="${s.end_time}"
                                data-cap="${s.max_capacity}" data-price="${s.price_per_slot}">Edit</button>
                            <form action="Manage_OpenPlay.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this session?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="session_id" value="${s.session_id}">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>`).join("");

            document.querySelectorAll(".edit-op-btn").forEach(btn => {
                btn.addEventListener("click", () => {
                    document.getElementById("editSessionId").value = btn.dataset.id;
                    document.getElementById("editSessionTitle").value = btn.dataset.title;
                    document.getElementById("editSessionType").value = btn.dataset.type;
                    document.getElementById("editSessionCourt").value = btn.dataset.court;
                    document.getElementById("editSessionDate").value = btn.dataset.date;
                    document.getElementById("editSessionStart").value = btn.dataset.start;
                    document.getElementById("editSessionEnd").value = btn.dataset.end;
                    document.getElementById("editSessionCapacity").value = btn.dataset.cap;
                    document.getElementById("editSessionPrice").value = btn.dataset.price;
                    new bootstrap.Modal(document.getElementById("editOpenPlayModal")).show();
                });
            });

            document.querySelectorAll(".roster-btn").forEach(btn => {
                btn.addEventListener("click", () => {
                    document.getElementById("participantsModalTitle").textContent = `Roster: ${btn.dataset.title}`;
                    fetch(`Manage_OpenPlay.php?api=1&participants_for=${btn.dataset.id}`)
                        .then(r => r.json())
                        .then(pData => {
                            const pList = pData.participants || [];
                            document.getElementById("participantsModalBody").innerHTML = pList.length === 0
                                ? `<p class="text-muted mb-0">No players have joined this session yet.</p>`
                                : `<table class="table table-sm"><thead><tr><th>Ref</th><th>Player</th><th>Slots</th><th>Guests</th><th>Action</th></tr></thead><tbody>` +
                                  pList.map(p => `<tr>
                                      <td>${escapeHtml(p.booking_ref)}</td>
                                      <td>${escapeHtml(p.first_name || p.username)}</td>
                                      <td>${p.slots_reserved}</td>
                                      <td>${escapeHtml(p.guest_names || "-")}</td>
                                      <td>
                                          <form action="Manage_OpenPlay.php" method="POST" class="d-inline">
                                              <input type="hidden" name="action" value="remove_participant">
                                              <input type="hidden" name="participant_id" value="${p.participant_id}">
                                              <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
                                          </form>
                                      </td>
                                  </tr>`).join("") + `</tbody></table>`;
                            new bootstrap.Modal(document.getElementById("participantsModal")).show();
                        });
                });
            });
        });
});
