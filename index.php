<?php
    require_once __DIR__ . '/include/db.php';
    session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="./include/images/logo.png">
    <title>Home - TFL Ticket Tracker</title>
</head>
<body>
    <h1>Welcome to TFL Ticket Tracker</h1>
    <p>This is the homepage of the TFL Ticket Tracker application.</p>
    <p><a href="auth/login.php">Login</a> | <a href="auth/register.php">Register</a></p>
    <p><a href="tickets/ticket_purchase.php">Purchase Ticket</a></p>

</body>
</html>