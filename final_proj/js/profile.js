// js/profile.js
document.addEventListener("DOMContentLoaded", () => {
    fetch("User_profile.php?api=1")
        .then(r => r.json())
        .then(data => {
            const p = data.profile || {};
            document.getElementById("firstName").value = p.first_name || "";
            document.getElementById("lastName").value = p.last_name || "";
            document.getElementById("email").value = p.email || "";
            document.getElementById("phone").value = p.phone || "";
            if (p.preferred_venue_id) document.getElementById("preferredBranch").value = p.preferred_venue_id;
            if (p.preferred_sport) document.getElementById("preferredSport").value = p.preferred_sport;
            if (p.skill_level) document.getElementById("skillLevel").value = p.skill_level;
            document.getElementById("bio").value = p.bio || "";
            if (p.avatar_path) document.getElementById("avatarPreview").src = p.avatar_path;

            document.getElementById("displayFullName").textContent = `${p.first_name || ""} ${p.last_name || ""}`.trim() || p.username || "Player";
            document.getElementById("displayUsername").textContent = `@${p.username || "player"} • Player Account`;
            document.getElementById("displaySport").textContent = p.preferred_sport || "Pickleball";
            document.getElementById("displaySkill").textContent = p.skill_level || "Intermediate";
        });
});
