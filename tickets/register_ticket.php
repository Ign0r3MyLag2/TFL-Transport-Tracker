<?php
    require_once __DIR__ . '/../include/private/db.php';
    session_start();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $Ticket_ID = $_POST['Ticket_ID'];
        $UUID = $_SESSION['UUID'];

        $stmt = mysqli_prepare($conn, 'UPDATE orders SET UUID = ? WHERE Ticket_ID = ?');
        mysqli_stmt_bind_param($stmt, 'ss', $UUID, $Ticket_ID);

        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
            mysqli_stmt_close($stmt);
            header('Location: ../auth/dashboard.php');
            echo "<p>Your ticket has been registered. If you are not redirected, use the button below.</p>
            <a href='../auth/dashboard.php'><button type='button'>Go to dashboard</button></a>";
            exit;
        } else {
            echo "<div class='form'> 
            <h3>There was an error registering the ticket. Please try again.</h3>
            <br/>Click here to <a href='../auth/dashboard.php'>return to dashboard</a>.
            </div>";
        }
        mysqli_stmt_close($stmt);
    }
?>
<doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../include/CSS/styles.css">
    <link rel="icon" type="image/x-icon" href="../include/images/logo.png">
    <title>Register Ticket - TFL Ticket Tracker</title>
</head>
<body>
</body>
</html>
