// js/openplay.js
document.addEventListener("DOMContentLoaded", () => {
    const casualContainer = document.getElementById("casualSessionsContainer");
    const mixedContainer  = document.getElementById("mixedSessionsContainer");
    const isMixed = Boolean(mixedContainer);
    const endpoint = isMixed ? "Join_Mixed.php" : "Join_Casual.php";
    const container = isMixed ? mixedContainer : casualContainer;

    function loadSessions() {
        const venueId = document.getElementById("filterBranch")?.value || "all";
        const date    = document.getElementById("filterDate")?.value || "";

        fetch(`${endpoint}?api=1&venue_id=${encodeURIComponent(venueId)}&session_date=${encodeURIComponent(date)}`)
            .then(r => r.json())
            .then(data => {
                if (!data.sessions || data.sessions.length === 0) {
                    container.innerHTML = `<div class="col-12 text-center py-5 text-muted">No upcoming Open Play sessions found.</div>`;
                    return;
                }
                container.innerHTML = data.sessions.map(s => `
                    <div class="col-md-6 col-lg-4">
                        <div class="card shadow-sm border-0 h-100">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="badge bg-success">${escapeHtml(s.venue_name)}</span>
                                    <span class="badge bg-light text-dark border">${s.slots_left} / ${s.max_capacity} slots left</span>
                                </div>
                                <h5 class="fw-bold">${escapeHtml(s.title)}</h5>
                                <p class="text-muted small mb-2">${escapeHtml(s.court_name)} &bull; ${s.session_date} (${s.start_time} - ${s.end_time})</p>
                                <p class="fw-bold text-success mb-3">&#8369;${Number(s.price_per_slot).toFixed(2)} / player</p>
                                <button type="button" class="btn btn-success mt-auto w-100 join-btn"
                                    ${s.slots_left <= 0 ? "disabled" : ""}
                                    data-id="${s.session_id}"
                                    data-title="${escapeHtml(s.title)}"
                                    data-meta="${escapeHtml(s.venue_name)} • ${s.session_date} (${s.start_time}-${s.end_time})"
                                    data-left="${s.slots_left}">
                                    ${s.slots_left <= 0 ? "Session Full" : "Reserve Spot"}
                                </button>
                            </div>
                        </div>
                    </div>
                `).join("");

                document.querySelectorAll(".join-btn").forEach(btn => {
                    btn.addEventListener("click", () => {
                        document.getElementById("modalSessionId").value = btn.dataset.id;
                        document.getElementById("modalSessionTitle").textContent = btn.dataset.title;
                        document.getElementById("modalSessionMeta").textContent = btn.dataset.meta;
                        const max = Math.min(4, parseInt(btn.dataset.left || "1", 10));
                        const selectEl = document.getElementById(isMixed ? "mixedSlots" : "slotCount");
                        selectEl.innerHTML = "";
                        for (let i = 1; i <= max; i++) {
                            selectEl.innerHTML += `<option value="${i}">${i} Slot${i > 1 ? "s" : ""}</option>`;
                        }
                        new bootstrap.Modal(document.getElementById(isMixed ? "joinMixedModal" : "joinSessionModal")).show();
                    });
                });
            });
    }

    document.getElementById(isMixed ? "filterMixedForm" : "filterCasualForm")?.addEventListener("submit", e => {
        e.preventDefault();
        loadSessions();
    });
    document.getElementById("resetFilterBtn")?.addEventListener("click", () => {
        document.getElementById("filterBranch").value = "all";
        document.getElementById("filterDate").value = "";
        loadSessions();
    });
    setTimeout(loadSessions, 150);
});
