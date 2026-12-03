// js/app.js - Shared bootstrap, dynamic DB venues/rates, CSRF & URL alerts
document.addEventListener("DOMContentLoaded", () => {
    const params = new URLSearchParams(window.location.search);
    const alertBox = document.getElementById("alertBox");
    if (alertBox) {
        if (params.get("success")) {
            alertBox.innerHTML = `<div class="alert alert-success alert-dismissible fade show">${escapeHtml(params.get("success"))}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
        } else if (params.get("error")) {
            alertBox.innerHTML = `<div class="alert alert-danger alert-dismissible fade show">${escapeHtml(params.get("error"))}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
        }
    }

    fetch("Home.php?api=1")
        .then(r => r.json())
        .then(data => {
            document.querySelectorAll(".csrf-token-field").forEach(el => el.value = data.csrf_token || "");

            const welcomeBadge = document.getElementById("welcomeBadge");
            if (welcomeBadge && data.full_name) {
                welcomeBadge.textContent = `Welcome Back, ${data.full_name}!`;
            }

            // Populate public branches dropdown (Home.html)
            const pubMenu = document.getElementById("publicBranchesDropdown");
            if (pubMenu && Array.isArray(data.venues)) {
                pubMenu.innerHTML = data.venues.map(v =>
                    `<li><a class="dropdown-item" href="Login.html">${escapeHtml(v.venue_name)}</a></li>`
                ).join("") + `<li><hr class="dropdown-divider"></li><li><a class="dropdown-item" href="Login.html">Sign in to Book a Branch</a></li>`;
            }

            // Populate player nav branches dropdown (User_Home.html)
            const navMenu = document.getElementById("navBranchesMenu");
            if (navMenu && Array.isArray(data.venues)) {
                navMenu.innerHTML = data.venues.map(v =>
                    `<li><a class="dropdown-item" href="Book_Court.html?venue_id=${v.venue_id}">${escapeHtml(v.venue_name)}</a></li>`
                ).join("") + `<li><hr class="dropdown-divider"></li><li><a class="dropdown-item" href="Book_Court.html">View All Venues & Courts</a></li>`;
            }

            // Populate all .venue-dropdown selects dynamically from Venues table
            document.querySelectorAll(".venue-dropdown").forEach(sel => {
                const includeAll = sel.dataset.includeAll === "true";
                const placeholder = sel.dataset.placeholder;
                const currentVal = sel.value || params.get("venue_id") || "";
                let opts = "";
                if (includeAll) opts += `<option value="all">All Branches</option>`;
                if (placeholder) opts += `<option value="">${escapeHtml(placeholder)}</option>`;
                (data.venues || []).forEach(v => {
                    opts += `<option value="${v.venue_id}">${escapeHtml(v.venue_name)}</option>`;
                });
                sel.innerHTML = opts;
                if (currentVal) sel.value = currentVal;
            });

            // Populate all .court-select dropdowns dynamically from Courts table
            document.querySelectorAll(".court-select").forEach(sel => {
                sel.innerHTML = (data.courts || []).map(c =>
                    `<option value="${c.court_id}">${escapeHtml(c.venue_name)} - ${escapeHtml(c.court_name)} (${escapeHtml(c.sport_type)})</option>`
                ).join("");
            });

            // Populate Court_Rates.html dynamically from Courts & Venues tables
            const ratesBody = document.getElementById("ratesTableBody");
            if (ratesBody && Array.isArray(data.courts)) {
                if (data.courts.length === 0) {
                    ratesBody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-muted">No courts found in database.</td></tr>`;
                } else {
                    ratesBody.innerHTML = data.courts.map(c => `
                        <tr>
                            <td class="fw-semibold">${escapeHtml(c.venue_name)}</td>
                            <td>${escapeHtml(c.court_name)} <span class="badge bg-light text-dark border">${escapeHtml(c.sport_type)}</span></td>
                            <td>&#8369;${Number(c.hourly_rate).toFixed(2)} / hr</td>
                            <td>&#8369;${Number(c.peak_rate || c.hourly_rate).toFixed(2)} / hr</td>
                            <td><a href="Book_Court.html?venue_id=${c.venue_id}" class="btn btn-outline-success btn-sm">Book Now</a></td>
                        </tr>
                    `).join("");
                }
            }
        })
        .catch(() => {});
});

function escapeHtml(str) {
    return String(str ?? "").replace(/[&<>"']/g, m => ({
        "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
    }[m]));
}
