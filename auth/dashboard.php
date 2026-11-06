<?php
session_start();


//Check if the user is logged in
if (!isset($_SESSION['UUID'])) {
    header("Refresh: 5; url=login.php");
    http_response_code(401);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Login Required - TFL Ticket Tracker</title>
        <link rel="stylesheet" href="../include/CSS/styles.css">
    </head>

    <body class="warning-body">
        <div class="dashboard-container-warning">
            <div class="warning-icon">!</div>

            <h1>Login Required</h1>

            <p>You must be logged in to access the dashboard.</p>

            <p class="redirect-text">
                Redirecting to login in
                <strong id="countdown">5</strong> seconds...
            </p>

            <a href="login.php" class="warning-button">
                Login Now
            </a>
        </div>

        <script>
            let seconds = 5;

            const countdown = setInterval(() => {
                seconds--;
                document.getElementById("countdown").textContent = seconds;

                // Redirect to login.php when countdown reaches 0
                if (seconds <= 0) {
                    clearInterval(countdown);
                    window.location.replace("login.php");
                }
            }, 1000);
        </script>
    </body>
    </html>
    <?php
    exit;
}
?>
<?php
// Database connection
require_once __DIR__ . '/../include/private/db.php';

// Get the UUID of the logged-in user
$UUID = $_SESSION['UUID'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../include/CSS/styles.css">
    <link rel="icon" type="image/x-icon" href="../include/images/logo.png">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="../include/JS/Ticket-carousel.js" defer></script>
    <script src="../include/JS/QR-generator.js" defer></script>
    <title>Dashboard - TFL Ticket Tracker</title>
</head>
<body class="dashboard-body">

    <?php require_once __DIR__ . '/../include/Templates/header.php'; ?>
    <main class="dashboard-container">
        <div class="dashboard-welcome">
            <h1>Welcome, <?php echo $_SESSION['F_Name'] . ' ' . $_SESSION['L_Name']; ?>!</h1>
            <p>Your email: <?php echo $_SESSION['Email']; ?></p>
            <p>Your username: <?php echo $_SESSION['Username']; ?></p>
            <p>Your User ID: <?php echo $_SESSION['UUID']; ?></p>
        </div>
    </main>

    <main class="dashboard-ticket-container">
        <div class="dashboard-ticket-view">
            <h2>Your Tickets</h2>
            <?php
            // Fetch tickets for the logged-in user
            $sql = "SELECT * FROM orders WHERE UUID = '$UUID'";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                $ticketCount = $result->num_rows;
                echo '<div class="ticket-carousel" aria-live="polite">';
                while ($row = $result->fetch_assoc()) {
                    echo '<div class="ticket-slide" hidden>';
                    echo '<p>Ticket ID: ' . htmlspecialchars($row['Ticket_ID'], ENT_QUOTES, 'UTF-8') . '</p>';
                    echo '<p>From: ' . htmlspecialchars($row['Start_Station'], ENT_QUOTES, 'UTF-8') . '</p>';
                    echo '<p>To: ' . htmlspecialchars($row['End_Station'], ENT_QUOTES, 'UTF-8') . '</p>';
                    echo '<p>Status: ' . htmlspecialchars($row['Ticket_Status'], ENT_QUOTES, 'UTF-8') . '</p>';
                    echo '<p>Purchased on: ' . htmlspecialchars($row['Date'], ENT_QUOTES, 'UTF-8') . '</p>';
                    echo '<p>Cost: £' . htmlspecialchars($row['Cost'], ENT_QUOTES, 'UTF-8') . '</p>';
                    $ticketId = htmlspecialchars($row['Ticket_ID'], ENT_QUOTES, 'UTF-8');
                    echo '<div class="ticket-qr-container">
                        <p>Ticket QR Code:</p>
                        <a href="../tickets/ticket_qr.php?id=' . urlencode($row['Ticket_ID']) . '" target="_blank" rel="noopener noreferrer" class="ticket-qr-link">
                            <div class="ticket-qr" data-ticket-id="' . $ticketId . '"></div>
                        </a>
                    </div>';
                    echo '</div>';
                }
                echo '</div>';
                if ($ticketCount > 1) {
                    echo '<div class="ticket-carousel-controls"> <span class="ticket-position" aria-live="polite"></span> <button type="button" class="ticket-next">Next</button> <button type="button" class="ticket-previous">Previous</button> </div>';
                }
                } else {
                    echo '<p>No tickets found.</p>';
                }
                ?>
            </div>
        </div>

        <div class="dashboard-ticket-register">
            <h2>Register a Ticket not bought on your account</h2>
            <form action="../tickets/register_ticket.php" method="post">
                <label for="Ticket_ID">Ticket ID:</label>
                <input type="text" name="Ticket_ID" placeholder="Enter Ticket ID" required>
                <button type="submit">Register Ticket</button>
            </form>
        </div>
    </main>

    <div class="dashboard-logout-button">
        <button type="button" onclick="window.location.href='logout.php'">Logout</button>
    </div>

    <?php require_once __DIR__ . '/../include/Templates/footer.php'; ?>

</body>
</html>