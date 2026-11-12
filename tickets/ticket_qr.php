
<?php
session_start();

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

require_once __DIR__ . '/../include/private/db.php';

$ticketId = is_string($_GET['id'] ?? null)
    ? trim($_GET['id'])
    : '';

if (!preg_match(
    '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
    $ticketId
)) {
    http_response_code(400);
    exit('Invalid ticket ID.');
}

$UUID = isset($_SESSION['UUID'])
    ? (string) $_SESSION['UUID']
    : '';

try {
    // Allow:
    // 1. An unlinked ticket, using its ticket ID.
    // 2. A linked ticket belonging to the signed-in user.
    //
    // Recheck ownership on every request.
    $stmt = $conn->prepare(
        "SELECT
            Ticket_ID,
            Start_Station,
            End_Station,
            Ticket_Status,
            Date,
            Cost
         FROM orders
         WHERE Ticket_ID = ?
           AND (
               UUID IS NULL
               OR TRIM(UUID) = ''
               OR (? <> '' AND UUID = ?)
           )
         LIMIT 1"
    );

    if (!$stmt) {
        throw new RuntimeException('Unable to prepare ticket query.');
    }

    $stmt->bind_param('sss', $ticketId, $UUID, $UUID);

    if (!$stmt->execute()) {
        throw new RuntimeException('Unable to execute ticket query.');
    }

    $ticket = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} catch (Throwable $exception) {
    error_log('Ticket QR lookup failed: ' . $exception->getMessage());

    http_response_code(500);
    exit('Unable to load your ticket. Please try again.');
}

if (!$ticket) {
    http_response_code(404);
    exit('Ticket not found or access denied.');
}

$displayCost = is_numeric($ticket['Cost'])
    ? '£' . number_format((float) $ticket['Cost'], 2)
    : 'Unavailable';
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

        <!-- Return -->
        <button type="button" class="back-button" onclick="window.close()">
            Back
        </button>

    </main>
</body>
</html>
