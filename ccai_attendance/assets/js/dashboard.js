document.addEventListener("DOMContentLoaded", () => {

    /* ===========================
       Fade Cards Animation
    =========================== */

    const cards = document.querySelectorAll(".card");

    cards.forEach((card, index) => {

        card.style.opacity = "0";
        card.style.transform = "translateY(20px)";

        setTimeout(() => {

            card.style.transition = ".5s ease";
            card.style.opacity = "1";
            card.style.transform = "translateY(0)";

        }, index * 120);

    });

    /* ===========================
       Active Sidebar Link Highlight
    =========================== */

    const currentPage =
        window.location.pathname.split("/").pop();

    document.querySelectorAll(".sidebar nav a")
        .forEach(link => {

            const href = link.getAttribute("href");

            if (!href) return;

            // safer match (avoids query string issues later)
            const cleanHref = href.split("?")[0];

            if (cleanHref === currentPage) {
                link.classList.add("active");
            }

        });

    /* ===========================
       Live Clock (mirrors the mobile
       app's HH:MM:SS timestamp)
    =========================== */

    const clockEl = document.getElementById("liveClock");

    if (clockEl) {

        const updateClock = () => {
            clockEl.textContent = new Date().toLocaleTimeString([], {
                hour: "2-digit",
                minute: "2-digit",
                second: "2-digit"
            });
        };

        updateClock();
        setInterval(updateClock, 1000);

    }

    /* ===========================
       Confirm Before Logout
       (custom modal, built here so every page gets it
       without editing each PHP file individually — runs
       regardless of whether this page has a #liveClock)
    =========================== */

    const logoutLink = document.querySelector(".nav-logout");

    if (logoutLink) {

        const logoutHref = logoutLink.getAttribute("href");

        const modal = document.createElement("div");
        modal.className = "logout-modal-overlay";
        modal.innerHTML = `
            <div class="logout-modal" role="alertdialog" aria-modal="true" aria-labelledby="logoutModalTitle">
                <div class="logout-modal-icon">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M15 16l5-4-5-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M20 12H9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <path d="M12 20H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <h3 id="logoutModalTitle">Log Out?</h3>
                <p>Are you sure you want to log out of CCAI Attendance?</p>
                <div class="logout-modal-actions">
                    <button type="button" class="secondary-btn" data-action="cancel">Cancel</button>
                    <button type="button" class="add-btn logout-confirm-btn" data-action="confirm">Logout</button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        const closeModal = () => modal.classList.remove("open");
        const openModal  = () => modal.classList.add("open");

        logoutLink.addEventListener("click", (e) => {
            e.preventDefault();
            openModal();
        });

        modal.addEventListener("click", (e) => {

            if (e.target === modal || e.target.dataset.action === "cancel") {
                closeModal();
            }

            if (e.target.closest('[data-action="confirm"]')) {
                window.location.href = logoutHref;
            }

        });

        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape" && modal.classList.contains("open")) {
                closeModal();
            }
        });

    }

});