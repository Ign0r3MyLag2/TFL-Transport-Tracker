<?php
require_once __DIR__ . '/../include/private/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    function UUID($data = null) {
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
    $UUID = UUID();
    $Username = mysqli_real_escape_string($conn, stripslashes($_POST['Username']));
    $Password = mysqli_real_escape_string($conn, stripslashes($_POST['Password']));
    $Email = mysqli_real_escape_string($conn, stripslashes($_POST['Email']));
    $F_Name = mysqli_real_escape_string($conn, stripslashes($_POST['F_Name']));
    $L_Name = mysqli_real_escape_string($conn, stripslashes($_POST['L_Name']));

    $query = "SELECT * FROM `users` WHERE Email = '$Email'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) > 0) {
        echo "<div class='form'> 
        <h3>Email already registered. Please use a different email or <a href='login.php'>login</a>.</h3>
        <br/>Click here to <a href='register.php'>try again</a>.
        </div>";
    } else {
        $query = "SELECT * FROM `users` WHERE Username = '$Username'";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) > 0) {
            echo "<div class='form'> 
            <h3>Username already taken. Please choose a different username or <a href='login.php'>sign in</a>.</h3>
            <br/>Click here to <a href='register.php'>try again</a>.
            </div>";
        } else {
            $hashedPassword = password_hash($Password, PASSWORD_DEFAULT); // Hashing password securely

            $query = "INSERT INTO `users` (UUID, F_Name, L_Name, Email, Username, Password)
                VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssssss", $UUID, $F_Name, $L_Name, $Email, $Username, $hashedPassword);
            if (mysqli_stmt_execute($stmt)) {
                echo "<div class='form'>
                <h3>You have registered successfully.</h3>
                <br/>Click here to <a href='login.php'>Login</a>.
                </div>";
            } else {
                echo "<div class='form'> 
                <h3>There was an error in the registration process. Please try again.</h3>
                <br/>Click here to <a href='register.php'>try again</a>.
                </div>";
            }
        }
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
    <title>Register - TFL Ticket Tracker</title>
</head>

<body class="register-body">

    <?php require_once __DIR__ . '/../include/Templates/header.php'; ?>

    <main class="register-container">
        <div class="register-form">
            <h1>Register</h1>
            <form action="" method="post">
                <input type="text" class="login-input" name="Username" placeholder="Username" required>

                <input type="password" class="login-input" name="Password" placeholder="Password" required>

                <input type="email" class="login-input" name="Email" placeholder="Email" required>

                <input type="text" class="login-input" name="F_Name" placeholder="First Name" required>	

                <input type="text" class="login-input" name="L_Name" placeholder="Last Name" required>	

                <button type="submit">Submit</button>
                <p class="link">Already have an account? <button type="button" onclick="window.location.href='login.php'">Login here</button></p>
            </form>
        </div>
    </main>

    <?php require_once __DIR__ . '/../include/Templates/footer.php'; ?>

</body>
</html>