<?php
$servername = "localhost";
$username = "";
$password = "";
$dbname = "tfl-tickets";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>