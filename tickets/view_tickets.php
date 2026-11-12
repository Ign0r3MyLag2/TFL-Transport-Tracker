<?php
session_start();

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

require_once __DIR__ . '/../include/private/checkout_helpers.php';

$ticket = null;
$ticketId = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ticketId = is_string($_POST['Ticket_ID'] ?? null)
        ? trim($_POST['Ticket_ID'])
        : '';

    // Validate the UUID format before querying the database.
    if (!preg_match(
        '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
        $ticketId
    )) {
        $error = 'Please enter a valid ticket ID.';
    } else {
        try {
            require_once __DIR__ . '/../include/private/db.php';

            // Only show tickets that are not linked to an account.
            // Do not retrieve or display the purchaser's email address.
            $stmt = $conn->prepare(
                "SELECT
                    Ticket_ID,
                    Start_Station,
                    End_Station,
                    Ticket_Status,
                    Cost,
                    Date
                 FROM orders
                 WHERE Ticket_ID = ?
                   AND (UUID IS NULL OR TRIM(UUID) = '')
                 LIMIT 1"
            );

            if (!$stmt) {
                throw new RuntimeException('Unable to prepare ticket lookup.');
            }

            $stmt->bind_param('s', $ticketId);

            if (!$stmt->execute()) {
                throw new RuntimeException('Unable to execute ticket lookup.');
            }

            $ticket = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$ticket) {
                $error = 'No unlinked ticket was found with that ID. '
                    . 'If your ticket is linked to an account, '
                    . 'log in to view it from your dashboard.';
            }
        } catch (Throwable $exception) {
            error_log(
                'Ticket lookup failed: ' . $exception->getMessage()
            );

            $error = 'Unable to look up your ticket right now. Please try again.';
        }
    }
}

$displayCost = $ticket && is_numeric($ticket['Cost'])
    ? '£' . number_format((float) $ticket['Cost'], 2)
    : 'Unavailable';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <meta name="referrer" content="no-referrer">

    <title>View Tickets - TFL Ticket Tracker</title>

    <link rel="stylesheet" href="../include/CSS/styles.css">
    <link rel="icon" href="../include/images/logo.png">

    <script
        src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"
        defer
    ></script>

    <script src="../include/JS/QR-generator.js" defer></script>
</head>

<body class="checkout-body">

<?php require __DIR__ . '/../include/Templates/header.php'; ?>

<main class="checkout-container">
    <section class="checkout-card checkout-review">

        <div class="checkout-heading">
            <span class="checkout-eyebrow">Find your booking</span>
            <h1>View your ticket</h1>
            <p>
                Enter the ticket ID from your receipt to view a ticket
                that is not linked to an account.
            </p>
        </div>

        <form method="post" class="ticket-lookup-form">
            <label for="Ticket_ID">Ticket ID</label>

            <div class="ticket-lookup-controls">
                <input
                    type="text"
                    id="Ticket_ID"
                    name="Ticket_ID"
                    value="<?= e($ticketId) ?>"
                    placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"
                    maxlength="36"
                    autocomplete="off"
                    autocapitalize="none"
                    spellcheck="false"
                    required
                >

                <button
                    type="submit"
                    class="checkout-button checkout-button-primary"
                >
                    Find ticket
                </button>
            </div>
        </form>

        <?php if ($error !== ''): ?>
            <p class="checkout-notice" role="alert">
                <?= e($error) ?>
            </p>
        <?php endif; ?>

        <?php if ($ticket): ?>

            <section
                class="ticket-lookup-result"
                aria-labelledby="ticket-details-title"
            >
                <h2 id="ticket-details-title">Your ticket</h2>

                <div class="checkout-route">
                    <div class="checkout-station">
                        <span>From</span>
                        <strong><?= e($ticket['Start_Station']) ?></strong>
                    </div>

                    <span class="checkout-route-arrow" aria-hidden="true">
                        →
                    </span>

                    <div class="checkout-station">
                        <span>To</span>
                        <strong><?= e($ticket['End_Station']) ?></strong>
                    </div>
                </div>

                <dl class="checkout-summary">
                    <div class="checkout-summary-item">
                        <dt>Ticket ID</dt>
                        <dd class="ticket-reference">
                            <?= e($ticket['Ticket_ID']) ?>
                        </dd>
                    </div>

                    <div class="checkout-summary-item">
                        <dt>Status</dt>
                        <dd><?= e($ticket['Ticket_Status']) ?></dd>
                    </div>

                    <div class="checkout-summary-item">
                        <dt>Purchased on</dt>
                        <dd><?= e($ticket['Date']) ?></dd>
                    </div>

                    <div class="checkout-summary-item checkout-summary-fare">
                        <dt>Fare</dt>
                        <dd><?= e($displayCost) ?></dd>
                    </div>
                </dl>

                <div class="ticket-lookup-qr">
                    <h2>Ticket QR code</h2>
                    <p>Click the QR code to open the full-size version.</p>

                    <a
                        href="ticket_qr.php?id=<?= e(
                            rawurlencode($ticket['Ticket_ID'])
                        ) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="ticket-lookup-qr-link"
                        aria-label="Open full-size ticket QR code in a new tab"
                    >
                        <div
                            class="ticket-qr"
                            data-ticket-id="<?= e($ticket['Ticket_ID']) ?>"
                            aria-hidden="true"
                        ></div>

                        <span>Open full-size QR code ↗</span>
                    </a>
                </div>
            </section>

        <?php endif; ?>

        <div class="checkout-actions">
            <a
                href="../index.php"
                class="checkout-button checkout-button-secondary"
            >
                Return to homepage
            </a>

            <a
                href="<?= !empty($_SESSION['UUID'])
                    ? '../auth/dashboard.php'
                    : '../auth/login.php'
                ?>"
                class="checkout-button checkout-button-primary"
            >
                <?= !empty($_SESSION['UUID'])
                    ? 'View my account tickets'
                    : 'Log in to view account tickets'
                ?>
            </a>
        </div>

    </section>
</main>

<?php require __DIR__ . '/../include/Templates/footer.php'; ?>

</body>
</html>