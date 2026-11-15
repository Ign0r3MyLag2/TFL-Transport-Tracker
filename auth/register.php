<?php
session_start();
require_once __DIR__ . '/../include/private/db.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['Username'] ?? ''));
    $password = (string)($_POST['Password'] ?? '');
    $email = trim((string)($_POST['Email'] ?? ''));
    $firstName = trim((string)($_POST['F_Name'] ?? ''));
    $lastName = trim((string)($_POST['L_Name'] ?? ''));

    if ($username === '' || $password === '' || $email === '' || $firstName === '' || $lastName === '') {
        $message = 'Please complete all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $message = 'Your password must be at least 8 characters long.';
    } elseif (strlen($username) > 255 || strlen($email) > 255 || strlen($firstName) > 50 || strlen($lastName) > 50) {
        $message = 'One or more fields are too long.';
    } else {
        $check = $conn->prepare('SELECT Email, Username FROM users WHERE Email = ? OR Username = ?');
        if (!$check) {
            error_log('Registration prepare failed: ' . $conn->error);
            $message = 'Registration is unavailable right now. Please try again later.';
        } else {
            $check->bind_param('ss', $email, $username);
            $check->execute();
            $rows = $check->get_result();
            while ($row = $rows->fetch_assoc()) {
                if (strcasecmp($row['Email'], $email) === 0) {
                    $message = 'Email already registered. Please log in or use another email.';
                    break;
                }
                if (strcasecmp($row['Username'], $username) === 0) {
                    $message = 'Username already taken. Please choose another username.';
                    break;
                }
            }
            $check->close();
            if ($message === '') {
                $uuidBytes = random_bytes(16);
                $uuidBytes[6] = chr((ord($uuidBytes[6]) & 0x0f) | 0x40);
                $uuidBytes[8] = chr((ord($uuidBytes[8]) & 0x3f) | 0x80);
                $uuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($uuidBytes), 4));
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('INSERT INTO users (UUID, F_Name, L_Name, Email, Username, Password) VALUES (?, ?, ?, ?, ?, ?)');
                if (!$stmt) {
                    error_log('Registration insert prepare failed: ' . $conn->error);
                    $message = 'Registration is unavailable right now. Please try again later.';
                } else {
                    $stmt->bind_param('ssssss', $uuid, $firstName, $lastName, $email, $username, $hash);
                    try {
                        if ($stmt->execute()) {
                            $message = 'You have registered successfully. You can now log in.';
                            $messageType = 'success';
                        } else {
                            $message = 'Registration failed. Please try again.';
                        }
                    } catch (mysqli_sql_exception $e) {
                        error_log('Registration insert failed: ' . $e->getMessage());
                        $message = 'Registration failed. Please try again.';
                    }
                    $stmt->close();
                }
            }
        }
    }
    if ($messageType !== 'success') $messageType = 'error';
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
            <?php if ($message !== ''): ?>
                <div class="auth-message auth-message--<?= $messageType ?>" role="<?= $messageType === 'success' ? 'status' : 'alert' ?>">
                    <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if ($messageType === 'success'): ?>
                        <p><a href="login.php">Log in now</a></p>
                    <?php else: ?>
                        <p><a href="register.php">Try again</a> or <a href="login.php">log in</a></p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <form action="" method="post">
                    <input type="text" class="login-input" name="Username" placeholder="Username" autocomplete="username" required>
                    <input type="password" class="login-input" name="Password" placeholder="Password" autocomplete="new-password" required>
                    <input type="email" class="login-input" name="Email" placeholder="Email" autocomplete="email" required>
                    <input type="text" class="login-input" name="F_Name" placeholder="First Name" autocomplete="given-name" required>
                    <input type="text" class="login-input" name="L_Name" placeholder="Last Name" autocomplete="family-name" required>
                    <button type="submit">Submit</button>
                    <p class="link">Already have an account? <button type="button" onclick="window.location.href='login.php'">Login here</button></p>
                </form>
            <?php endif; ?>
        </div>
    </main>
    <?php require_once __DIR__ . '/../include/Templates/footer.php'; ?>
</body>
</html>
