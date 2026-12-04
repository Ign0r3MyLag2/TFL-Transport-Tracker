<?php
$dbHost = "localhost";
$dbUser = "";
$dbPassword = "";
$dbName = "tfl-tickets";

$conn = new mysqli($dbHost, $dbUser, $dbPassword, $dbName);

if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    http_response_code(500);
    exit("Database connection failed.");
}
?>
