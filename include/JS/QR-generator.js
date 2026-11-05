document.addEventListener("DOMContentLoaded", function () {
    // Generate ticket QR codes
    document.querySelectorAll(".ticket-qr").forEach(function (element) {
        new QRCode(element, {
            text: element.dataset.ticketId,
            width: 128,
            height: 128
        });
    });
});