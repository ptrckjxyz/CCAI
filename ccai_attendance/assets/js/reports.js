/* ==========================================================
   CCAI ATTENDANCE
   REPORTS PAGE
========================================================== */

document.addEventListener("DOMContentLoaded", () => {


    /* ======================
       DATE INPUT LIMIT
       Prevent future dates
    ====================== */

    const dateInput = document.querySelector(
        'input[name="date"]'
    );


    if(dateInput){

        const today = new Date()
            .toISOString()
            .split("T")[0];


        dateInput.max = today;

    }



    /* ======================
       PRINT REPORT
    ====================== */

    const printButton = document.querySelector(
        ".page-header .add-btn"
    );


    if(printButton){

        printButton.addEventListener(
            "click",
            () => {

                window.print();

            }
        );

    }


    /* ======================
       EXCEL EXPORT (date range)
       - cap both inputs at today
       - keep "To" from landing before "From" and
         vice versa, since export_report.php just
         swaps them silently otherwise
    ====================== */

    const exportStart = document.getElementById("exportStart");
    const exportEnd   = document.getElementById("exportEnd");
    const exportForm  = document.getElementById("exportForm");

    if (exportStart && exportEnd) {

        const today = new Date()
            .toISOString()
            .split("T")[0];

        exportStart.max = today;
        exportEnd.max   = today;

        exportStart.addEventListener("change", () => {
            exportEnd.min = exportStart.value;
            if (exportEnd.value && exportEnd.value < exportStart.value) {
                exportEnd.value = exportStart.value;
            }
        });

        exportEnd.addEventListener("change", () => {
            exportStart.max = exportEnd.value > today ? today : exportEnd.value;
            if (exportStart.value && exportStart.value > exportEnd.value) {
                exportStart.value = exportEnd.value;
            }
        });

    }

    if (exportForm) {

        exportForm.addEventListener("submit", (e) => {

            if (!exportStart.value || !exportEnd.value) {
                e.preventDefault();
                alert("Please choose both a start and end date to export.");
            }

        });

    }


    /* ======================
       LIVE SEARCH
       (consistent with Teachers / Attendance pages)
    ====================== */

    const search = document.getElementById("searchInput");
    const tableBody = document.querySelector("#reportTable tbody");
    const dataRows = document.querySelectorAll("#reportTable tbody tr:not(.empty-row)");

    if (search && tableBody) {

        const noMatchRow = document.createElement("tr");
        noMatchRow.className = "no-match-row";
        noMatchRow.innerHTML = `<td colspan="10" class="empty">No teachers match your search.</td>`;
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


});