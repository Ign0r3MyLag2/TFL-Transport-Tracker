<?php
session_start();
if (!isset($_SESSION['Username'])) {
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

// Get the username of the logged-in user
$username = $_SESSION['Username'];
?>

<button type="button" onclick="window.location.href='logout.php'">Logout</button>
