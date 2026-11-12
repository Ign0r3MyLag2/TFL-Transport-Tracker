<?php
session_start();

header('Cache-Control: no-store');

require_once __DIR__ . '/../include/private/checkout_helpers.php';

if (!isset($_SESSION['selected_journey'])) {
    header('Location: ../index.php', true, 303);
    exit;
}

$booking = bookingDetails($_SESSION['selected_journey']);

// Your current Cost column supports values up to 99.99.
// An unavailable fare is allowed.
$canPurchase = $booking['fare_pence'] === null
    || $booking['fare_pence'] <= 9999;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout - TFL Ticket Tracker</title>

    <link rel="stylesheet" href="../include/CSS/styles.css">
    <link rel="icon" href="../include/images/logo.png">
</head>

<body class="checkout-body">

<?php require __DIR__ . '/../include/Templates/header.php'; ?>

<main class="checkout-container">
    <section class="checkout-card checkout-review">

        <div class="checkout-heading">
            <span class="checkout-eyebrow">Your booking</span>
            <h1>Your selected journey</h1>
            <p>Review your journey details before continuing.</p>
        </div>

        <div class="checkout-route">
            <div class="checkout-station">
                <span>From</span>
                <strong><?= e($booking['from']) ?></strong>
            </div>

            <span class="checkout-route-arrow" aria-hidden="true">→</span>

            <div class="checkout-station">
                <span>To</span>
                <strong><?= e($booking['to']) ?></strong>
            </div>
        </div>

        <dl class="checkout-summary">
            <div class="checkout-summary-item">
                <dt>Departure</dt>
                <dd>
                    <?= e(journeyTime($booking['departure'] ?? null)) ?>
                </dd>
            </div>

            <div class="checkout-summary-item">
                <dt>Arrival</dt>
                <dd>
                    <?= e(journeyTime($booking['arrival'] ?? null)) ?>
                </dd>
            </div>

            <div class="checkout-summary-item">
                <dt>Duration</dt>
                <dd>
                    <?= e(
                        isset($booking['duration'])
                            ? $booking['duration'] . ' minutes'
                            : 'Unavailable'
                    ) ?>
                </dd>
            </div>

            <div class="checkout-summary-item checkout-summary-fare">
                <dt>Fare</dt>
                <dd><?= e(fareText($booking)) ?></dd>
            </div>
        </dl>

        <?php if ($booking['fare_pence'] === null): ?>
            <p class="checkout-notice">
                Fare information is unavailable for this journey.
                You can still continue with your purchase.
            </p>
        <?php endif; ?>

        <section class="checkout-stages" aria-labelledby="journey-stages-title">
            <h2 id="journey-stages-title">Journey details</h2>

            <?php if (empty($booking['legs'])): ?>
                <p class="checkout-notice">
                    Detailed journey stages are unavailable.
                </p>
            <?php else: ?>
                <ol class="checkout-stage-list">
                    <?php foreach ($booking['legs'] as $index => $leg): ?>
                        <li class="checkout-stage">
                            <span class="checkout-stage-number" aria-hidden="true">
                                <?= $index + 1 ?>
                            </span>

                            <div class="checkout-stage-content">
                                <div class="checkout-stage-heading">
                                    <h3>
                                        <?= e(
                                            $leg['line']
                                                ?: ($leg['mode'] ?? 'Transport')
                                        ) ?>
                                    </h3>

                                    <span class="checkout-stage-duration">
                                        <?= e(
                                            isset($leg['duration'])
                                                ? $leg['duration'] . ' minutes'
                                                : 'Duration unavailable'
                                        ) ?>
                                    </span>
                                </div>

                                <dl class="checkout-stage-route">
                                    <div>
                                        <dt>From</dt>
                                        <dd><?= e($leg['from'] ?? 'Unavailable') ?></dd>
                                    </div>

                                    <div>
                                        <dt>To</dt>
                                        <dd><?= e($leg['to'] ?? 'Unavailable') ?></dd>
                                    </div>
                                </dl>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>

        <?php if (!$canPurchase): ?>
            <p class="checkout-notice" role="alert">
                This fare exceeds the supported booking amount.
            </p>
        <?php endif; ?>

        <div class="checkout-actions">
            <a
                href="../index.php"
                class="checkout-button checkout-button-secondary"
            >
                Choose another journey
            </a>

            <?php if ($canPurchase): ?>
                <a
                    href="purchase.php"
                    class="checkout-button checkout-button-primary"
                >
                    Continue to purchase
                </a>
            <?php endif; ?>
        </div>

    </section>
</main>

<?php require __DIR__ . '/../include/Templates/footer.php'; ?>

</body>
</html>