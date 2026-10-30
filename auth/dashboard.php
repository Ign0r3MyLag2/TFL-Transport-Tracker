<?php
session_start();
if (!isset($_SESSION['UUID'])) {
    echo '
    <div class="centered-body">
        <div class="message-box">
            <p>To be able to access this page</p>
            <p>Please <a href="./login.php">login</a>!</p>
        </div>
    </div>
    ';
    die();
}

// Database connection
require_once __DIR__ . '/../include/db.php';

// Get the UUID of the logged-in user
$UUID = $_SESSION['UUID'];
?>
<Doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../include/CSS/styles.css">
    <title>Dashboard - TFL Ticket Tracker</title>
</head>
<body>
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
                echo '<ul>';
                while ($row = $result->fetch_assoc()) {
                    echo '<li>Ticket ID: ' . $row['Ticket_ID'] . ' - Status: ' . $row['Status'] . '</li>';
                    echo '<li>Purchased on: ' . $row['Date'] . ' - Cost: £' . $row['Cost'] . '</li>';
                }
                echo '</ul>';
            } else {
                echo '<p>No tickets found.</p>';
            }
            ?>
        </div>
    </div>
    <button type="button" onclick="window.location.href='logout.php'">Logout</button>

