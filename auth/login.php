<?php
session_start();
require_once __DIR__ . '/../include/private/db.php';

$message = '';
$messageType = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['Username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        $message = 'Please enter your username and password.';
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare('SELECT UUID, Username, F_Name, L_Name, Email, Password FROM users WHERE Username = ? LIMIT 1');
        if (!$stmt) {
            $message = 'Unable to log in right now. Please try again later.';
            $messageType = 'error';
            error_log('Login prepare failed: ' . $conn->error);
        } else {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();
            if ($user && password_verify($password, $user['Password'])) {
                session_regenerate_id(true);
                foreach (['UUID', 'Username', 'F_Name', 'L_Name', 'Email'] as $key) {
                    $_SESSION[$key] = $user[$key];
                }
                $success = true;
                $message = 'You have logged in successfully. Redirecting to your dashboard...';
                $messageType = 'success';
                header('Refresh: 3; url=dashboard.php');
            } else {
                $message = 'Username or password is incorrect.';
                $messageType = 'error';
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
    <title>Login - TFL Ticket Tracker</title>
</head>
<body class="login-body">
    <?php require_once __DIR__ . '/../include/Templates/header.php'; ?>
    <main class="login-container">
        <div class="login-form">
            <h1>Login</h1>
            <?php if ($message !== ''): ?>
                <div class="auth-message auth-message--<?= $messageType ?>" role="<?= $success ? 'status' : 'alert' ?>">
                    <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if ($success): ?>
                        <p><a href="dashboard.php">Go to dashboard now</a></p>
                    <?php else: ?>
                        <p><a href="login.php">Try again</a></p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <form action="" method="post">
                    <input type="text" class="login-input" name="Username" placeholder="Username" autocomplete="username" required>
                    <input type="password" class="login-input" name="password" placeholder="Password" autocomplete="current-password" required>
                    <button type="submit">Log In</button>
                    <p class="link">Don't have an account? <button type="button" onclick="window.location.href='register.php'">Register Now</button></p>
                </form>
            <?php endif; ?>
        </div>
    </main>
    <?php require_once __DIR__ . '/../include/Templates/footer.php'; ?>
</body>
</html>
