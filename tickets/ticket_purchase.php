<?php
    require_once __DIR__ . '/../include/private/db.php';
    session_start();
    
    $UUID = $_SESSION['UUID'] ?? null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            function Ticket_ID($data = null) {
            // Generate 16 bytes (128 bits) of random data or use the data passed into the function.
            $data = $data ?? random_bytes(16);
            assert(strlen($data) == 16);

            // Set version to 0100
            $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
            // Set bits 6-7 to 10
            $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

            // Output the 36 character UUID.
            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
        }
        $query = "INSERT INTO `orders` (UUID, Ticket_ID, Ticket_Status, Cost, QR) VALUES (?, ?, 'Pending', ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        $Ticket_ID = Ticket_ID();
        $Cost = mysqli_real_escape_string($conn, stripslashes($_POST['Cost']));
        $QR = Ticket_ID();

        mysqli_stmt_bind_param($stmt, "ssss", $UUID, $Ticket_ID, $Cost, $QR);
        if (mysqli_stmt_execute($stmt)) {
            echo "<div class='form'>
            <h3>Your ticket has been purchased successfully.</h3>
            <p>Your Ticket ID is: " . htmlspecialchars($Ticket_ID, ENT_QUOTES, 'UTF-8') . "</p>
            <p>If you have not registered your ticket please keep this Ticket ID safe as you will need it to get your ticket or register it.</p>
            <br/>Click here to <a href='../index.php'>return to the homepage</a>.
            </div>";
        } else {
            echo "<div class='form'> 
            <h3>There was an error in the ticket purchase process. Please try again.</h3>
            <br/>Click here to <a href='ticket_purchase.php'>try again</a>.
            </div>";
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../include/CSS/styles.css">
    <link rel="icon" type="image/x-icon" href="../include/images/logo.png">
    <title>Ticket Purchase - TFL Ticket Tracker</title>
</head>
<body>
    <div class="form">
        <h1>Purchase Ticket</h1>
        <form action="" method="post">
            <label for="Cost">Ticket Cost (£):</label>
            <input type="number" class="login-input" name="Cost" placeholder="Enter ticket cost" required>
            <button type="submit">Purchase Ticket</button>
        </form>
    </div>
</body>
</html>