/* ==========================================
   CCAI Attendance Login
========================================== */

document.addEventListener("DOMContentLoaded", function () {

    /* ==========================
       Show / Hide Password
    ========================== */

    const password = document.getElementById("password");
    const toggle = document.getElementById("togglePassword");

    if (toggle && password) {

        toggle.addEventListener("click", function () {

            if (password.type === "password") {

                password.type = "text";
                toggle.innerHTML = "🙈";

            } else {

                password.type = "password";
                toggle.innerHTML = "👁";

            }

        });

    }

    /* ==========================
       Input Focus Animation
    ========================== */

    const inputs = document.querySelectorAll("input");

    inputs.forEach(input => {

        input.addEventListener("focus", function () {

            this.parentElement.classList.add("active");

        });

        input.addEventListener("blur", function () {

            this.parentElement.classList.remove("active");

        });

    });

    /* ==========================
       Login Button Loading Effect
    ========================== */

    const form = document.querySelector("form");
    const loginBtn = document.querySelector(".login-btn");

    if (form && loginBtn) {

        form.addEventListener("submit", function () {

            loginBtn.disabled = true;

            loginBtn.innerHTML = "Signing In...";

            loginBtn.style.opacity = ".85";

        });

    }

    /* ==========================
       Card Fade Animation
    ========================== */

    const card = document.querySelector(".login-card");

    if (card) {

        card.style.opacity = "0";
        card.style.transform = "translateY(25px)";

        setTimeout(() => {

            card.style.transition = ".6s ease";

            card.style.opacity = "1";

            card.style.transform = "translateY(0px)";

        }, 150);

    }

    /* ==========================
       Floating Logo Animation
    ========================== */

    const logo = document.querySelector(".logo");

    if (logo) {

        let direction = 1;

        setInterval(() => {

            logo.style.transition = "2s ease";

            logo.style.transform =
                direction === 1
                    ? "translateY(-8px)"
                    : "translateY(8px)";

            direction *= -1;

        }, 2000);

    }

});