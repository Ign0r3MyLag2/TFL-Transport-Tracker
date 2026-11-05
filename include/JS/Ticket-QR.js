
document.addEventListener("DOMContentLoaded", function () {
    // Get the QR code container
    const qrContainer = document.getElementById("full-qr");

    // Get the ticket ID from the HTML data attribute
    if (!qrContainer) return;

    const ticketId = qrContainer.dataset.ticketId;

    if (!ticketId) {
        console.error("Ticket ID not found.");
        return;
    }

    // Check that QRCode library is loaded
    if (typeof QRCode === "undefined") {
        console.error("QR Code library has not loaded.");
        return;
    }

    // Calculate QR code size
    const qrSize = Math.min(
        400,
        Math.max(100, window.innerWidth - 80)
    );

    // Generate full-size QR code
    new QRCode(qrContainer, {
        text: ticketId,
        width: qrSize,
        height: qrSize,
        colorDark: "#000000",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });
});
