document.addEventListener("DOMContentLoaded", () => {

    /* ==========================================
       ROW FADE-IN ANIMATION
    ========================================== */

    const dataRows = document.querySelectorAll("#teacherTable tbody tr:not(.empty-row)");

    dataRows.forEach((row, index) => {

        row.style.opacity = "0";
        row.style.transform = "translateY(10px)";

        setTimeout(() => {

            row.style.transition = "0.4s ease";
            row.style.opacity = "1";
            row.style.transform = "translateY(0)";

        }, index * 60);

    });


    /* ==========================================
       LIVE SEARCH FILTER
    ========================================== */

    const searchInput = document.getElementById("searchInput");
    const tableBody = document.querySelector("#teacherTable tbody");

    if (searchInput && tableBody) {

        // Build a "no matches" row once, reused as needed
        const noMatchRow = document.createElement("tr");
        noMatchRow.className = "no-match-row";
        noMatchRow.innerHTML = `<td colspan="7" class="empty">No teachers match your search.</td>`;
        noMatchRow.style.display = "none";
        tableBody.appendChild(noMatchRow);

        searchInput.addEventListener("keyup", function () {

            const value = this.value.toLowerCase();
            let visibleCount = 0;

            dataRows.forEach(row => {

                const text = row.textContent.toLowerCase();
                const isMatch = text.includes(value);

                row.style.display = isMatch ? "" : "none";

                if (isMatch) visibleCount++;

            });

            noMatchRow.style.display = (visibleCount === 0 && dataRows.length > 0) ? "" : "none";

        });

    }


    /* ==========================================
       HIGHLIGHT ROW ON HOVER (ENHANCED UX)
    ========================================== */

    dataRows.forEach(row => {

        row.addEventListener("mouseenter", () => {
            row.style.transform = "scale(1.01)";
        });

        row.addEventListener("mouseleave", () => {
            row.style.transform = "scale(1)";
        });

    });

});