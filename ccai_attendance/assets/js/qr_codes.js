/* ==========================================================
   CCAI ATTENDANCE
   QR CODES PAGE
========================================================== */

document.addEventListener("DOMContentLoaded", () => {

    /* ======================
       SUCCESS MESSAGE
    ====================== */

    const message = document.querySelector(".success-message");

    if(message){

        setTimeout(() => {

            message.style.transition = "opacity .4s ease";
            message.style.opacity = "0";

            setTimeout(() => {

                message.remove();

            },400);

        },4000);

    }

    /* ======================
       PRINT BUTTON
    ====================== */

    const printButton = document.querySelector(".action-buttons .add-btn");

    if(printButton){

        printButton.addEventListener("click", () => {

            window.print();

        });

    }

    /* ======================
       GENERATE FORM:
       show only the input that matches the chosen
       period (Day / Week / Month)
    ====================== */

    const generateForm = document.getElementById("generateForm");

    if (generateForm) {

        const periodRadios = generateForm.querySelectorAll('input[name="period"]');
        const periodInputs = generateForm.querySelectorAll(".period-input");

        const syncPeriodInputs = () => {

            const selected = generateForm.querySelector('input[name="period"]:checked');
            const activePeriod = selected ? selected.value : "month";

            periodInputs.forEach(input => {
                input.style.display = (input.dataset.period === activePeriod) ? "" : "none";
            });

        };

        periodRadios.forEach(radio => {
            radio.addEventListener("change", syncPeriodInputs);
        });

        syncPeriodInputs();

    }

    /* ======================
       DOWNLOAD BUTTON
       Captures the QR card in its stacked, centered layout
       (same look as the printed version) and triggers a real
       file download — not a print dialog.
    ====================== */

    const downloadBtn = document.getElementById("downloadQrBtn");
    const qrCard = document.querySelector(".qr-card");

    if (downloadBtn && qrCard) {

        downloadBtn.addEventListener("click", async () => {

            if (typeof html2canvas === "undefined") {
                alert("Couldn't load the image capture library. Check your internet connection and try again.");
                return;
            }

            const originalLabel = downloadBtn.textContent;
            downloadBtn.textContent = "Preparing...";
            downloadBtn.disabled = true;

            qrCard.classList.add("capturing");

            try {

                const canvas = await html2canvas(qrCard, {
                    backgroundColor: "#ffffff",
                    scale: 2,
                    useCORS: true
                });

                const dateLabel = (typeof CCAI_QR_DATE !== "undefined") ? CCAI_QR_DATE : "qr";

                canvas.toBlob(blob => {

                    const url = URL.createObjectURL(blob);
                    const link = document.createElement("a");

                    link.href = url;
                    link.download = `CCAI-Attendance-QR-${dateLabel}.png`;

                    document.body.appendChild(link);
                    link.click();
                    link.remove();

                    URL.revokeObjectURL(url);

                });

            } catch (err) {

                alert("Something went wrong generating the download. Please try again.");

            } finally {

                qrCard.classList.remove("capturing");
                downloadBtn.textContent = originalLabel;
                downloadBtn.disabled = false;

            }

        });

    }

});