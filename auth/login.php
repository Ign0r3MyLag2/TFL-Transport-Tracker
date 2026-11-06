<?php
session_start();
require_once __DIR__ . '/../include/private/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Escape and strip tags from the input
    $Username = mysqli_real_escape_string($conn, stripslashes($_POST['Username']));
    $Password = mysqli_real_escape_string($conn, stripslashes($_POST['password']));

    // Query to fetch user data based on the provided username
    $sql = "SELECT * FROM users WHERE Username = '$Username'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        // Fetch the user row
        $row = $result->fetch_assoc();
        $hashedPassword = $row['Password'];

        // Verify the provided password with the hashed password
        if (password_verify($Password, $hashedPassword)) {
            // Set session variables with user data
            $_SESSION["UUID"] = $row["UUID"];
            $_SESSION["Username"] = $row["Username"];
            $_SESSION["F_Name"] = $row["F_Name"];
            $_SESSION["L_Name"] = $row["L_Name"];
            $_SESSION["Email"] = $row["Email"];

            // Redirect to the dashboard
            header("Location: dashboard.php");
            exit();
        } else {
            // Display an error message if the password is incorrect
            echo "<div class='form'>
            <h3>Username/password is incorrect.</h3>
            <br/>Click here to <a href='login.php'>Login</a></div>";
        }
    } else {
        // Display an error message if the username does not exist
        echo "<div class='form'>
        <h3>Username/password is incorrect.</h3>
        <br/>Click here to <a href='login.php'>Login</a></div>";
    }
} else {
    // Display the login form
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../include/CSS/styles.css">
    <link rel="icon" type="image/x-icon" href="../include/images/logo.png">
    <title>Login - TFL Ticket Tracker</title>
</head>

<body class="login-body">

    <?php require_once __DIR__ . '/../include/Templates/header.php'; ?>

    <main class="login-container">
        <div class="login-form">
            <h1>Login</h1>
            <form action="" method="post">
                <input type="text" class="login-input" name="Username" placeholder="Username" required>
                <input type="password" class="login-input" name="password" placeholder="Password" required>
                <button type="submit">Log In</button>
                <p class="link">Don't have an account? <button type="button" onclick="window.location.href='register.php'">Register Now</button></p>
            </form>
        </div>
    </main>

    <?php require_once __DIR__ . '/../include/Templates/footer.php'; ?>

</body>
</html>
<?php
}
?>