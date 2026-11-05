document.addEventListener("DOMContentLoaded", function () {
    // Ticket carousel
    document.querySelectorAll(".ticket-carousel").forEach(function (carousel) {
        const tickets = Array.from(carousel.querySelectorAll(".ticket-slide"));
        const controls = carousel.nextElementSibling;
        let currentTicket = 0;

        if (tickets.length === 0) return;

        function showTicket(index) {
            currentTicket = (index + tickets.length) % tickets.length;

            tickets.forEach(function (ticket, ticketIndex) {
                ticket.hidden = ticketIndex !== currentTicket;
            });

            if (controls && controls.classList.contains("ticket-carousel-controls")) {
                controls.querySelector(".ticket-position").textContent =
                    (currentTicket + 1) + " of " + tickets.length;
            }
        }

        showTicket(0);

        if (controls && controls.classList.contains("ticket-carousel-controls")) {
            controls.querySelector(".ticket-previous").addEventListener("click", function () {
                showTicket(currentTicket - 1);
            });

            controls.querySelector(".ticket-next").addEventListener("click", function () {
                showTicket(currentTicket + 1);
            });
        }
    });
});