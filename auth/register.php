<?php
require_once __DIR__ . '/../include/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $UUID = uniqid();
    $Username = mysqli_real_escape_string($conn, stripslashes($_POST['Username']));
    $Password = mysqli_real_escape_string($conn, stripslashes($_POST['Password']));
    $Email = mysqli_real_escape_string($conn, stripslashes($_POST['Email']));
    $F_Name = mysqli_real_escape_string($conn, stripslashes($_POST['F_Name']));
    $L_Name = mysqli_real_escape_string($conn, stripslashes($_POST['L_Name']));

    $query = "SELECT * FROM `users` WHERE Email = '$Email'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) > 0) {
        echo "<div class='form'> 
        <h3>Email already registered. Please use a different email or login.</h3>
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
?>
<!DOCTYPE html>
        <form action="" method="post">
            <label for="Username">Username:</label>
            <input type="text" class="login-input" name="Username" placeholder="Username" required>

            <label for="F_Name">First Name:</label>
            <input type="text" class="login-input" name="F_Name" placeholder="First Name" required>	

            <label for="L_Name">Last Name:</label>
            <input type="text" class="login-input" name="L_Name" placeholder="Last Name" required>	

            <label for="Password">Password:</label>
            <input type="password" class="login-input" name="Password" placeholder="Password" required>

            <label for="Email">Email:</label>
            <input type="email" class="login-input" name="Email" placeholder="Email" required>

            <button type="submit">Submit</button>
            <p class="link">Already have an account? <a href="login.php">Login here</a></p>
        </form>
</html>