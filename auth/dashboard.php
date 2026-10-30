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

    //show a warning message if the user is not logged in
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
require_once __DIR__ . '/../include/db.php';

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
    <title>Dashboard - TFL Ticket Tracker</title>
</head>
<body>

    <?php require_once __DIR__ . '/../include/header.php'; ?>

    <div class="User-Info">
        <div class="message-box">
            <h1>Welcome, <?php echo $_SESSION['F_Name'] . ' ' . $_SESSION['L_Name']; ?>!</h1>
            <p>Your email: <?php echo $_SESSION['Email']; ?></p>
            <p>Your username: <?php echo $_SESSION['Username']; ?></p>
            <p>Your User ID: <?php echo $_SESSION['UUID']; ?></p>
        </div>
    </div>
    <div class="Ticket-Info">
        <div class="message-box">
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
                    echo '<p>Ticket ID: ' . htmlspecialchars($row['Ticket_ID'], ENT_QUOTES, 'UTF-8') . ' - Status: ' . htmlspecialchars($row['Ticket_Status'], ENT_QUOTES, 'UTF-8') . '</p>';
                    echo '<p>Purchased on: ' . htmlspecialchars($row['Date'], ENT_QUOTES, 'UTF-8') . ' - Cost: £' . htmlspecialchars($row['Cost'], ENT_QUOTES, 'UTF-8') . '</p>';
                    echo '<div>Ticket QR Code: <div class="ticket-qr" data-ticket-id="' . htmlspecialchars($row['Ticket_ID'], ENT_QUOTES, 'UTF-8') . '"></div></div>';
                    echo '</div>';
                }
                echo '</div>';
                if ($ticketCount > 1) {
                    echo '<div class="ticket-carousel-controls"><button type="button" class="ticket-previous">Previous</button> <span class="ticket-position" aria-live="polite"></span> <button type="button" class="ticket-next">Next</button></div>';
                }
            } else {
                echo '<p>No tickets found.</p>';
            }
            ?>
        </div>
    </div>
    <div class="Ticket-Registration">
        <div class="message-box">
            <h2>Register a Ticket not bought on your account</h2>
            <form action="../tickets/register_ticket.php" method="post">
                <label for="Ticket_ID">Ticket ID:</label>
                <input type="text" name="Ticket_ID" placeholder="Enter Ticket ID" required>
                <button type="submit">Register Ticket</button>
            </form>
        </div>
    </div>




    <script>
        document.querySelectorAll('.ticket-carousel').forEach(function (carousel) {
            var tickets = Array.from(carousel.querySelectorAll('.ticket-slide'));
            var controls = carousel.nextElementSibling;
            var currentTicket = 0;

            function showTicket(index) {
                currentTicket = (index + tickets.length) % tickets.length;
                tickets.forEach(function (ticket, ticketIndex) {
                    ticket.hidden = ticketIndex !== currentTicket;
                });
                if (controls && controls.classList.contains('ticket-carousel-controls')) {
                    controls.querySelector('.ticket-position').textContent = (currentTicket + 1) + ' of ' + tickets.length;
                }
            }

            showTicket(0);
            if (controls && controls.classList.contains('ticket-carousel-controls')) {
                controls.querySelector('.ticket-previous').addEventListener('click', function () {
                    showTicket(currentTicket - 1);
                });
                controls.querySelector('.ticket-next').addEventListener('click', function () {
                    showTicket(currentTicket + 1);
                });
            }
        });

        document.querySelectorAll('.ticket-qr').forEach(function (element) {
            new QRCode(element, {
                text: element.dataset.ticketId,
                width: 128,
                height: 128
            });
        });
    </script>
    <button type="button" onclick="window.location.href='logout.php'">Logout</button>

    <?php require_once __DIR__ . '/../include/footer.php'; ?>

</body>
</html>