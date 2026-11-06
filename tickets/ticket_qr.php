
<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['UUID'])) {
    header('Location: ../pages/login.php');
    exit;
}

// Database connection
require_once __DIR__ . '/../include/private/db.php';

// Get the ticket ID from the URL
$ticketId = $_GET['id'] ?? '';

if (!is_string($ticketId) || $ticketId === '') {
    http_response_code(400);
    exit('Invalid ticket ID.');
}

// Verify that the ticket belongs to the logged-in user
$stmt = $conn->prepare(
    "SELECT Ticket_ID, Start_Station, End_Station, Ticket_Status, Date, Cost
     FROM orders
     WHERE Ticket_ID = ? AND UUID = ?
     LIMIT 1"
);

if (!$stmt) {
    http_response_code(500);
    exit('Unable to load ticket.');
}

$UUID = $_SESSION['UUID'];

$stmt->bind_param("ss", $ticketId, $UUID);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    exit('Ticket not found or access denied.');
}

$ticket = $result->fetch_assoc();

$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket QR Code - TFL Ticket Tracker</title>
    <link rel="icon" type="image/x-icon" href="../include/images/logo.png">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
    <script src="../include/JS/Ticket-QR.js" defer></script>
    <link rel="stylesheet" href="../include/CSS/styles.css">
</head>

<body class="ticket-qr-page">

    <main class="ticket-container">
        <h1>Your Ticket QR Code</h1>
        <p class="ticket-subtitle">
            Present this QR code when required.
        </p>
        <!-- Full-size QR Code -->
        <div class="qr-wrapper">
            <div
                id="full-qr"
                data-ticket-id="<?= htmlspecialchars(
                    (string)$ticket['Ticket_ID'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>">
            </div>
        </div>
        <!-- Ticket Details -->
        <div class="ticket-information">
            <p>
                <strong>Ticket ID:</strong>
                <?= htmlspecialchars((string)$ticket['Ticket_ID'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <p>
                <strong>From:</strong>
                <?= htmlspecialchars((string)$ticket['Start_Station'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <p>
                <strong>To:</strong>
                <?= htmlspecialchars((string)$ticket['End_Station'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <p>
                <strong>Status:</strong>
                <span class="ticket-status">
                    <?= htmlspecialchars((string)$ticket['Ticket_Status'], ENT_QUOTES, 'UTF-8') ?>
                </span>
            </p>
            <p>
                <strong>Purchased On:</strong>
                <?= htmlspecialchars((string)$ticket['Date'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <p>
                <strong>Cost:</strong>
                £<?= htmlspecialchars((string)$ticket['Cost'], ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>

        <!-- Return to Dashboard -->
        <button type="button" class="back-button" onclick="window.close()">
            Back to Dashboard
        </button>

    </main>
</body>
</html>
