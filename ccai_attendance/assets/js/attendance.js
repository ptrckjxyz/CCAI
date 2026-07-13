/* ==========================================
   CCAI Attendance Logs
========================================== */

document.addEventListener("DOMContentLoaded", () => {

    /* ===========================
       Fade In Animation
    =========================== */

    const cards = document.querySelectorAll(".stat-card");

    cards.forEach((card, index) => {

        card.style.opacity = "0";
        card.style.transform = "translateY(20px)";

        setTimeout(() => {

            card.style.transition = ".45s ease";

            card.style.opacity = "1";

            card.style.transform = "translateY(0)";

        }, index * 120);

    });

    /* ===========================
       Table Fade
    =========================== */

    const table = document.querySelector(".table-container");

    if (table) {

        table.style.opacity = "0";
        table.style.transform = "translateY(20px)";

        setTimeout(() => {

            table.style.transition = ".5s ease";

            table.style.opacity = "1";

            table.style.transform = "translateY(0)";

        }, 350);

    }

    /* ===========================
       Live Search
    =========================== */

    const search = document.getElementById("searchInput");
    const tableBody = document.querySelector("#attendanceTable tbody");
    const dataRows = document.querySelectorAll("#attendanceTable tbody tr:not(.empty-row)");

    if (search && tableBody) {

        const noMatchRow = document.createElement("tr");
        noMatchRow.className = "no-match-row";
        noMatchRow.innerHTML = `<td colspan="8" class="empty">No logs match your search.</td>`;
        noMatchRow.style.display = "none";
        tableBody.appendChild(noMatchRow);

        search.addEventListener("keyup", function () {

            const value = this.value.toLowerCase();
            let visibleCount = 0;

            dataRows.forEach(row => {

                const isMatch = row.textContent.toLowerCase().includes(value);

                row.style.display = isMatch ? "" : "none";

                if (isMatch) visibleCount++;

            });

            noMatchRow.style.display = (visibleCount === 0 && dataRows.length > 0) ? "" : "none";

        });

    }

    /* ===========================
       Row Hover Effect
    =========================== */

    dataRows.forEach(row => {

        row.addEventListener("mouseenter", () => {

            row.style.transform = "scale(1.005)";

            row.style.transition = ".2s";

        });

        row.addEventListener("mouseleave", () => {

            row.style.transform = "scale(1)";

        });

    });

    /* ===========================
       Highlight Today's Logs
    =========================== */

    const today = new Date().toISOString().slice(0, 10);

    dataRows.forEach(row => {

        if (row.dataset.logDate === today) {

            row.style.background = "#F5FBFF";

            row.style.fontWeight = "500";

        }

    });

});