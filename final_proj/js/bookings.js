// js/bookings.js
document.addEventListener("DOMContentLoaded", () => {
    fetch("Booking.php?api=1")
        .then(r => r.json())
        .then(data => {
            const courts = data.court_reservations || [];
            const ops    = data.open_play_bookings || [];

            const activeCourts = courts.filter(c => c.status === "Confirmed" || c.status === "Pending");
            const activeOps    = ops.filter(o => o.status === "Joined");

            document.getElementById("countCourts").textContent = activeCourts.length;
            document.getElementById("countOpenPlay").textContent = activeOps.length;

            const courtsEl = document.getElementById("upcomingCourtsList");
            courtsEl.innerHTML = activeCourts.length === 0
                ? `<div class="col-12 text-center py-4 text-muted">No active private court reservations.</div>`
                : activeCourts.map(c => `
                    <div class="col-md-6">
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <span class="badge bg-success">${escapeHtml(c.status)}</span>
                                    <small class="text-muted fw-bold">${escapeHtml(c.booking_ref)}</small>
                                </div>
                                <h5 class="fw-bold mt-2">${escapeHtml(c.venue_name)} - ${escapeHtml(c.court_name)}</h5>
                                <p class="small text-muted mb-2">${c.reservation_date} &bull; ${c.start_time} - ${c.end_time}</p>
                                <p class="fw-bold text-success mb-3">&#8369;${Number(c.total_amount).toFixed(2)}</p>
                                <button class="btn btn-outline-danger btn-sm cancel-btn" data-action="cancel_court" data-id="${c.reservation_id}">Cancel Booking</button>
                            </div>
                        </div>
                    </div>`).join("");

            const opsEl = document.getElementById("upcomingOpenPlayList");
            opsEl.innerHTML = activeOps.length === 0
                ? `<div class="col-12 text-center py-4 text-muted">No active Open Play sessions joined.</div>`
                : activeOps.map(o => `
                    <div class="col-md-6">
                        <div class="card shadow-sm border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <span class="badge bg-success">${escapeHtml(o.session_type)}</span>
                                    <small class="text-muted fw-bold">${escapeHtml(o.booking_ref)}</small>
                                </div>
                                <h5 class="fw-bold mt-2">${escapeHtml(o.title)}</h5>
                                <p class="small text-muted mb-2">${escapeHtml(o.venue_name)} (${escapeHtml(o.court_name)}) &bull; ${o.session_date} (${o.start_time}-${o.end_time})</p>
                                <p class="fw-bold text-success mb-3">${o.slots_reserved} slot(s) &bull; &#8369;${Number(o.total_amount).toFixed(2)}</p>
                                <button class="btn btn-outline-danger btn-sm cancel-btn" data-action="leave_openplay" data-id="${o.participant_id}">Leave Session</button>
                            </div>
                        </div>
                    </div>`).join("");

            const historyRows = [
                ...courts.map(c => ({
                    ref: c.receipt_no || c.booking_ref,
                    type: "Private Court",
                    details: `${c.venue_name} - ${c.court_name}`,
                    sched: `${c.reservation_date} ${c.start_time}-${c.end_time}`,
                    amount: c.total_amount,
                    status: c.status,
                    method: c.payment_method || "GCash"
                })),
                ...ops.map(o => ({
                    ref: o.receipt_no || o.booking_ref,
                    type: o.session_type,
                    details: `${o.venue_name} - ${o.title}`,
                    sched: `${o.session_date} ${o.start_time}-${o.end_time}`,
                    amount: o.total_amount,
                    status: o.status,
                    method: o.payment_method || "GCash"
                }))
            ];

            document.getElementById("historyTableBody").innerHTML = historyRows.length === 0
                ? `<tr><td colspan="7" class="text-center py-4 text-muted">No booking history yet.</td></tr>`
                : historyRows.map(h => `
                    <tr>
                        <td class="fw-semibold">${escapeHtml(h.ref)}</td>
                        <td>${escapeHtml(h.type)}</td>
                        <td>${escapeHtml(h.details)}</td>
                        <td>${escapeHtml(h.sched)}</td>
                        <td>&#8369;${Number(h.amount).toFixed(2)}</td>
                        <td><span class="badge bg-secondary">${escapeHtml(h.status)}</span></td>
                        <td class="text-end"><button class="btn btn-outline-success btn-sm view-receipt-btn" data-receipt='${JSON.stringify(h)}'>View</button></td>
                    </tr>`).join("");

            document.querySelectorAll(".cancel-btn").forEach(btn => {
                btn.addEventListener("click", () => {
                    document.getElementById("confirmActionType").value = btn.dataset.action;
                    document.getElementById("confirmTargetId").value = btn.dataset.id;
                    new bootstrap.Modal(document.getElementById("confirmActionModal")).show();
                });
            });

            document.querySelectorAll(".view-receipt-btn").forEach(btn => {
                btn.addEventListener("click", () => {
                    const r = JSON.parse(btn.dataset.receipt);
                    document.getElementById("receiptModalBody").innerHTML = `
                        <p><strong>Receipt / Ref:</strong> ${escapeHtml(r.ref)}</p>
                        <p><strong>Type:</strong> ${escapeHtml(r.type)}</p>
                        <p><strong>Details:</strong> ${escapeHtml(r.details)}</p>
                        <p><strong>Schedule:</strong> ${escapeHtml(r.sched)}</p>
                        <p><strong>Payment Method:</strong> ${escapeHtml(r.method)}</p>
                        <p class="fs-5 fw-bold text-success mb-0">Total Paid: &#8369;${Number(r.amount).toFixed(2)}</p>`;
                    new bootstrap.Modal(document.getElementById("receiptModal")).show();
                });
            });
        });
});
