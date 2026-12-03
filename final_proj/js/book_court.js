// js/book_court.js
document.addEventListener("DOMContentLoaded", () => {
    const dateInput = document.getElementById("bookingDate");
    const filterForm = document.getElementById("courtFilterForm");
    const container = document.getElementById("courtsAvailabilityContainer");
    const params = new URLSearchParams(window.location.search);

    if (dateInput && !dateInput.value) {
        dateInput.value = new Date().toISOString().split("T")[0];
    }

    function loadAvailability() {
        const venueId = document.getElementById("venueFilter")?.value || params.get("venue_id") || "all";
        const search  = document.getElementById("courtSearch")?.value || "";
        const date    = dateInput?.value || new Date().toISOString().split("T")[0];

        fetch(`Book_Court.php?api=1&venue_id=${encodeURIComponent(venueId)}&court_search=${encodeURIComponent(search)}&booking_date=${encodeURIComponent(date)}`)
            .then(r => r.json())
            .then(data => {
                if (!data.courts || data.courts.length === 0) {
                    container.innerHTML = `<div class="col-12 text-center py-5 text-muted">No courts found for the selected filter.</div>`;
                    return;
                }
                container.innerHTML = data.courts.map(c => {
                    const slotBtns = c.slots.map(s => {
                        if (s.state === "available") {
                            return `<button type="button" class="btn btn-sm btn-outline-success slot-btn"
                                data-court-id="${c.court_id}"
                                data-court-name="${escapeHtml(c.court_name)}"
                                data-venue-name="${escapeHtml(c.venue_name)}"
                                data-date="${data.date}"
                                data-time="${s.time}"
                                data-label="${s.label}"
                                data-rate="${s.rate}">${s.label}</button>`;
                        } else if (s.state === "booked") {
                            return `<button type="button" class="btn btn-sm btn-secondary" disabled>${s.label}</button>`;
                        }
                        return `<button type="button" class="btn btn-sm btn-danger" disabled>${s.label}</button>`;
                    }).join(" ");

                    return `
                    <div class="col-md-6">
                        <div class="card shadow-sm border-0 h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h5 class="fw-bold mb-0">${escapeHtml(c.court_name)}</h5>
                                        <small class="text-muted">${escapeHtml(c.venue_name)} &bull; ${escapeHtml(c.sport_type)}</small>
                                    </div>
                                    <span class="badge bg-success">&#8369;${Number(c.hourly_rate).toFixed(2)}/hr</span>
                                </div>
                                <div class="d-flex flex-wrap gap-2 mt-3">${slotBtns}</div>
                            </div>
                        </div>
                    </div>`;
                }).join("");

                document.querySelectorAll(".slot-btn").forEach(btn => {
                    btn.addEventListener("click", () => openBookingModal(btn.dataset));
                });
            });
    }

    let currentRate = 0;
    function openBookingModal(ds) {
        document.getElementById("modalCourtId").value = ds.courtId;
        document.getElementById("modalResDate").value = ds.date;
        document.getElementById("modalStartTime").value = ds.time;
        document.getElementById("modalCourtTitle").textContent = ds.courtName;
        document.getElementById("modalVenueName").textContent = ds.venueName;
        document.getElementById("modalDateDisplay").textContent = ds.date;
        document.getElementById("modalStartDisplay").textContent = ds.label;
        currentRate = parseFloat(ds.rate || 0);
        updateTotalCost();
        new bootstrap.Modal(document.getElementById("bookCourtModal")).show();
    }

    function updateTotalCost() {
        const hrs = parseInt(document.getElementById("durationHours").value || "1", 10);
        document.getElementById("modalTotalCost").innerHTML = `&#8369;${(currentRate * hrs).toFixed(2)}`;
    }

    document.getElementById("durationHours")?.addEventListener("change", updateTotalCost);
    filterForm?.addEventListener("submit", e => { e.preventDefault(); loadAvailability(); });
    setTimeout(loadAvailability, 150);
});
