/* =========================================
   BIDORA - Main JavaScript
   ========================================= */

document.addEventListener("DOMContentLoaded", function () {

    const countdowns = document.querySelectorAll(
        ".auction-countdown"
    );

    function updateCountdowns() {

        countdowns.forEach(function (countdown) {

            const endTime = new Date(
                countdown.dataset.end
            ).getTime();

            if (!Number.isFinite(endTime)) {
                countdown.textContent = "Time unavailable";
                return;
            }

            const now = Date.now();
            const remaining = endTime - now;

            if (remaining <= 0) {

                countdown.textContent = "Auction ended";
                countdown.classList.add("expired");

                const card = countdown.closest(".product-card");

                if (card) {
                    const button = card.querySelector(
                        ".product-button"
                    );

                    if (button) {
                        button.textContent = "View Auction";
                    }
                }

                return;
            }

            const days = Math.floor(
                remaining / (1000 * 60 * 60 * 24)
            );

            const hours = Math.floor(
                (remaining / (1000 * 60 * 60)) % 24
            );

            const minutes = Math.floor(
                (remaining / (1000 * 60)) % 60
            );

            const seconds = Math.floor(
                (remaining / 1000) % 60
            );

            const format = number =>
                String(number).padStart(2, "0");

            countdown.textContent =
                (days > 0 ? days + "d " : "") +
                format(hours) + "h " +
                format(minutes) + "m " +
                format(seconds) + "s left";

            countdown.classList.toggle("urgent", remaining < 3600000);

        });
    }

    updateCountdowns();

    if (countdowns.length > 0) {
        setInterval(updateCountdowns, 1000);
    }


});