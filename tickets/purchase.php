<?php
session_start();

header('Cache-Control: no-store');

require_once __DIR__ . '/../include/private/checkout_helpers.php';
require_once __DIR__ . '/../include/private/send_receipt.php';

// Original ticket UUID generator.
function Ticket_ID($data = null) {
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

$receipt = isset($_GET['complete'])
    ? ($_SESSION['purchase_receipt'] ?? null)
    : null;

$booking = isset($_SESSION['selected_journey'])
    ? bookingDetails($_SESSION['selected_journey'])
    : null;

if (!$booking && !$receipt) {
    header('Location: ../index.php', true, 303);
    exit;
}

$_SESSION['purchase_csrf'] =
    $_SESSION['purchase_csrf'] ?? bin2hex(random_bytes(32));

$csrf = $_SESSION['purchase_csrf'];

$error = '';
$emailInput = '';

$loggedIn = !empty($_SESSION['UUID']);

$mode = $loggedIn
    ? 'account'
    : ($_SESSION['purchase_mode'] ?? 'choose');

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && !$receipt
) {
    $submittedToken = $_POST['csrf'] ?? null;

    if (
        !is_string($submittedToken)
        || !hash_equals($csrf, $submittedToken)
    ) {
        $error = 'This form has expired. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';

        // Choose guest checkout or show the inline login form.
        if (
            !$loggedIn
            && in_array($action, ['guest', 'login', 'choose'], true)
        ) {
            $_SESSION['purchase_mode'] = $action;
            $mode = $action;
        }

        // Log in without leaving the purchase page.
        elseif ($action === 'signin' && !$loggedIn) {
            $mode = 'login';
            $_SESSION['purchase_mode'] = 'login';

            if (time() < ($_SESSION['purchase_login_after'] ?? 0)) {
                $error = 'Please wait a moment before trying again.';
            } else {
                $_SESSION['purchase_login_after'] = time() + 2;

                $username = is_string($_POST['Username'] ?? null)
                    ? trim($_POST['Username'])
                    : '';

                $password = is_string($_POST['password'] ?? null)
                    ? $_POST['password']
                    : '';

                try {
                    require_once __DIR__ . '/../include/private/db.php';

                    $stmt = mysqli_prepare(
                        $conn,
                        'SELECT UUID, Username, F_Name, L_Name, Email, Password
                         FROM users
                         WHERE Username = ?
                         LIMIT 1'
                    );

                    if (!$stmt) {
                        throw new RuntimeException(
                            'Unable to prepare login query.'
                        );
                    }

                    mysqli_stmt_bind_param(
                        $stmt,
                        's',
                        $username
                    );

                    if (!mysqli_stmt_execute($stmt)) {
                        throw new RuntimeException(
                            'Unable to execute login query.'
                        );
                    }

                    $result = mysqli_stmt_get_result($stmt);
                    $user = $result->fetch_assoc();

                    mysqli_stmt_close($stmt);

                    if (
                        $user
                        && password_verify($password, $user['Password'])
                    ) {
                        session_regenerate_id(true);

                        foreach (
                            ['UUID', 'Username', 'F_Name', 'L_Name', 'Email']
                            as $key
                        ) {
                            $_SESSION[$key] = $user[$key];
                        }

                        unset(
                            $_SESSION['purchase_mode'],
                            $_SESSION['purchase_login_after']
                        );

                        header('Location: purchase.php', true, 303);
                        exit;
                    }

                    $error = 'Username/password is incorrect.';
                } catch (Throwable $exception) {
                    error_log(
                        'Checkout login failed: ' . $exception->getMessage()
                    );

                    $error = 'Unable to log in right now. Please try again.';
                }
            }
        }

        // Complete the purchase.
        elseif ($action === 'purchase' && $booking) {
            // Guests have no user UUID. Ticket UUID generation is separate.
            $UUID = $loggedIn
                ? (string) $_SESSION['UUID']
                : null;

            // Signed-in email is always taken from the session.
            $Email = $loggedIn
                ? ($_SESSION['Email'] ?? '')
                : ($_POST['Email'] ?? '');

            $Email = is_string($Email) ? trim($Email) : '';
            $emailInput = $Email;

            if (!$loggedIn && $mode !== 'guest') {
                $error = 'Please choose guest checkout or log in first.';
            } elseif (
                !filter_var($Email, FILTER_VALIDATE_EMAIL)
                || strlen($Email) > 255
            ) {
                $error = $loggedIn
                    ? 'Your account email is missing or invalid. Please log out and log in again.'
                    : 'Please enter a valid email address.';
            } elseif (
                $booking['fare_pence'] !== null
                && $booking['fare_pence'] > 9999
            ) {
                // The existing Cost column is varchar(5).
                $error = 'This fare exceeds the supported booking amount.';
            } else {
                try {
                    require_once __DIR__ . '/../include/private/db.php';

                    $Ticket_ID = Ticket_ID();

                    // Unknown fares are stored as blank, not as zero.
                    $Cost = $booking['fare_pence'] === null
                        ? ''
                        : number_format(
                            $booking['fare_pence'] / 100,
                            2,
                            '.',
                            ''
                        );

                    $Start_Station = $booking['from'];
                    $End_Station = $booking['to'];

                    $stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO orders (
                            UUID,
                            Email,
                            Ticket_ID,
                            Ticket_Status,
                            Cost,
                            Start_Station,
                            End_Station
                        ) VALUES (?, ?, ?, 'Valid', ?, ?, ?)"
                    );

                    if (!$stmt) {
                        throw new RuntimeException(
                            'Unable to prepare order.'
                        );
                    }

                    mysqli_stmt_bind_param(
                        $stmt,
                        'ssssss',
                        $UUID,
                        $Email,
                        $Ticket_ID,
                        $Cost,
                        $Start_Station,
                        $End_Station
                    );

                    if (!mysqli_stmt_execute($stmt)) {
                        throw new RuntimeException(
                            'Unable to save order.'
                        );
                    }

                    mysqli_stmt_close($stmt);
                } catch (Throwable $exception) {
                    error_log(
                        'Purchase failed: ' . $exception->getMessage()
                    );

                    $error = 'Your purchase could not be saved. Please try again.';
                }

                if ($error === '') {
                    $receipt = [
                        'ticket_id' => $Ticket_ID,
                        'email' => $Email,
                        'booking' => $booking,
                        'purchased_at' => (
                            new DateTimeImmutable(
                                'now',
                                new DateTimeZone('Europe/London')
                            )
                        )->format('d M Y, H:i'),
                        'email_sent' => false,
                    ];

                    // Consume the booking before sending the email.
                    unset(
                        $_SESSION['selected_journey'],
                        $_SESSION['purchase_mode']
                    );

                    $_SESSION['purchase_csrf'] =
                        bin2hex(random_bytes(32));

                    $_SESSION['purchase_receipt'] = $receipt;

                    // An email failure must not undo or duplicate the order.
                    $_SESSION['purchase_receipt']['email_sent'] =
                        sendReceipt($receipt);

                    header(
                        'Location: purchase.php?complete=1',
                        true,
                        303
                    );
                    exit;
                }
            }
        }
    }
}

$displayBooking = $receipt
    ? bookingDetails($receipt['booking'])
    : $booking;

$canPurchase = $displayBooking['fare_pence'] === null
    || $displayBooking['fare_pence'] <= 9999;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Purchase Ticket - TFL Ticket Tracker</title>

    <link rel="stylesheet" href="../include/CSS/styles.css">
    <link rel="icon" href="../include/images/logo.png">
</head>

<body class="purchase-body">

<?php require __DIR__ . '/../include/Templates/header.php'; ?>

<main class="purchase-container">
    <section class="purchase-form checkout-review">

        <div class="checkout-heading">
            <span class="checkout-eyebrow">
                <?= $receipt ? 'Booking complete' : 'Your booking' ?>
            </span>

            <h1>
                <?= $receipt ? 'Purchase confirmed' : 'Purchase your ticket' ?>
            </h1>

            <p>
                <?= $receipt
                    ? 'Your ticket has been purchased successfully.'
                    : 'Review your journey and complete your purchase.'
                ?>
            </p>
        </div>

        <?php if ($error !== ''): ?>
            <p class="journey-error" role="alert">
                <?= e($error) ?>
            </p>
        <?php endif; ?>

        <!-- Journey information -->

        <div class="checkout-route">
            <div class="checkout-station">
                <span>From</span>
                <strong><?= e($displayBooking['from']) ?></strong>
            </div>

            <span class="checkout-route-arrow" aria-hidden="true">→</span>

            <div class="checkout-station">
                <span>To</span>
                <strong><?= e($displayBooking['to']) ?></strong>
            </div>
        </div>

        <dl class="checkout-summary">
            <div class="checkout-summary-item">
                <dt>Departure</dt>
                <dd>
                    <?= e(
                        journeyTime($displayBooking['departure'] ?? null)
                    ) ?>
                </dd>
            </div>

            <div class="checkout-summary-item">
                <dt>Arrival</dt>
                <dd>
                    <?= e(
                        journeyTime($displayBooking['arrival'] ?? null)
                    ) ?>
                </dd>
            </div>

            <div class="checkout-summary-item">
                <dt>Duration</dt>
                <dd>
                    <?= e(
                        isset($displayBooking['duration'])
                            ? $displayBooking['duration'] . ' minutes'
                            : 'Unavailable'
                    ) ?>
                </dd>
            </div>

            <div class="checkout-summary-item checkout-summary-fare">
                <dt>Fare</dt>
                <dd><?= e(fareText($displayBooking)) ?></dd>
            </div>
        </dl>

        <?php if ($receipt): ?>

            <!-- Purchase confirmation -->

            <dl class="checkout-summary">
                <div class="checkout-summary-item">
                    <dt>Ticket ID</dt>
                    <dd class="ticket-reference">
                        <?= e($receipt['ticket_id']) ?>
                    </dd>
                </div>

                <div class="checkout-summary-item">
                    <dt>Purchased</dt>
                    <dd><?= e($receipt['purchased_at']) ?></dd>
                </div>

                <div class="checkout-summary-item">
                    <dt>Receipt email</dt>
                    <dd><?= e($receipt['email']) ?></dd>
                </div>

                <div class="checkout-summary-item">
                    <dt>Email status</dt>
                    <dd>
                        <?= $receipt['email_sent']
                            ? 'Sent'
                            : 'Could not send'
                        ?>
                    </dd>
                </div>
            </dl>

            <?php if ($receipt['email_sent']): ?>
                <p class="checkout-notice" role="status">
                    Your receipt has been sent to
                    <?= e($receipt['email']) ?>.
                </p>
            <?php else: ?>
                <p class="checkout-notice" role="status">
                    Your ticket is saved, but we could not email your
                    receipt. Please keep your ticket ID so you can
                    access or register your ticket.
                </p>
            <?php endif; ?>

            <div class="checkout-actions">
                <a
                    href="../index.php"
                    class="checkout-button checkout-button-secondary"
                >
                    Return to homepage
                </a>

                <?php if ($loggedIn): ?>
                    <a
                        href="../auth/dashboard.php"
                        class="checkout-button checkout-button-primary"
                    >
                        View my tickets
                    </a>
                <?php endif; ?>
            </div>

        <?php else: ?>

            <?php if ($booking['fare_pence'] === null): ?>
                <p class="checkout-notice">
                    Fare information is unavailable for this journey.
                    You can still complete your purchase.
                </p>
            <?php endif; ?>

            <?php if ($mode === 'choose'): ?>

                <!-- Guest or account choice -->

                <section aria-labelledby="checkout-options-title">
                    <h2 id="checkout-options-title">
                        How would you like to check out?
                    </h2>

                    <form method="post" class="checkout-choice">
                        <input
                            type="hidden"
                            name="csrf"
                            value="<?= e($csrf) ?>"
                        >

                        <button
                            type="submit"
                            name="action"
                            value="guest"
                        >
                            Continue as guest
                        </button>

                        <button
                            type="submit"
                            name="action"
                            value="login"
                        >
                            Log in to check out
                        </button>
                    </form>
                </section>

            <?php elseif ($mode === 'login'): ?>

                <!-- Inline login -->

                <section class="login-form purchase-login">
                    <h2>Log in</h2>

                    <form method="post">
                        <input
                            type="hidden"
                            name="csrf"
                            value="<?= e($csrf) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="signin"
                        >

                        <label for="Username">Username</label>
                        <input
                            type="text"
                            id="Username"
                            name="Username"
                            class="login-input"
                            placeholder="Username"
                            autocomplete="username"
                            required
                        >

                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="login-input"
                            placeholder="Password"
                            autocomplete="current-password"
                            required
                        >

                        <button type="submit">Log In</button>
                    </form>
                </section>

                <form method="post">
                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= e($csrf) ?>"
                    >

                    <button
                        type="submit"
                        name="action"
                        value="guest"
                    >
                        Continue as guest instead
                    </button>
                </form>

            <?php else: ?>

                <!-- Purchase form -->

                <?php if ($loggedIn): ?>
                    <p class="checkout-notice">
                        Checking out as
                        <strong>
                            <?= e($_SESSION['Username'] ?? 'your account') ?>
                        </strong>.
                        This ticket will be linked to your account.
                    </p>
                <?php else: ?>
                    <p class="checkout-notice">
                        Checking out as a guest.
                        Enter your email address to receive your receipt.
                    </p>
                <?php endif; ?>

                <form method="post">
                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= e($csrf) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="purchase"
                    >

                    <label for="Email">Email for your receipt</label>
                    <input
                        type="email"
                        id="Email"
                        name="Email"
                        maxlength="255"
                        autocomplete="email"
                        value="<?= e(
                            $loggedIn
                                ? ($_SESSION['Email'] ?? '')
                                : $emailInput
                        ) ?>"
                        <?= $loggedIn ? 'readonly' : 'required' ?>
                    >

                    <!-- Disabled fields are not submitted. -->

                    <fieldset disabled class="purchase-card-fields">
                        <legend>Card details</legend>

                        <label for="CardHolder_Name">
                            Cardholder name
                        </label>
                        <input
                            type="text"
                            id="CardHolder_Name"
                            disabled
                        >

                        <label for="Card_Number">
                            Card number
                        </label>
                        <input
                            type="text"
                            id="Card_Number"
                            disabled
                        >

                        <label for="Expiry_Date">
                            Expiry date
                        </label>
                        <input
                            type="text"
                            id="Expiry_Date"
                            placeholder="MM/YY"
                            disabled
                        >

                        <label for="CVV">CVV</label>
                        <input
                            type="text"
                            id="CVV"
                            disabled
                        >
                    </fieldset>

                    <?php if (!$canPurchase): ?>
                        <p class="checkout-notice" role="alert">
                            This fare exceeds the supported booking amount.
                        </p>
                    <?php endif; ?>

                    <button
                        type="submit"
                        <?= !$canPurchase ? 'disabled' : '' ?>
                    >
                        Purchase Ticket
                    </button>
                </form>

                <?php if (!$loggedIn): ?>
                    <form method="post">
                        <input
                            type="hidden"
                            name="csrf"
                            value="<?= e($csrf) ?>"
                        >

                        <button
                            type="submit"
                            name="action"
                            value="login"
                        >
                            Log in instead
                        </button>
                    </form>
                <?php endif; ?>

            <?php endif; ?>

            <div class="checkout-actions">
                <a
                    href="checkout.php"
                    class="checkout-button checkout-button-secondary"
                >
                    Back to journey details
                </a>

                <a
                    href="../index.php"
                    class="checkout-button checkout-button-secondary"
                >
                    Choose another journey
                </a>
            </div>

        <?php endif; ?>

    </section>
</main>

<?php require __DIR__ . '/../include/Templates/footer.php'; ?>

</body>
</html>