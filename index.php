<?php
    require_once __DIR__ . '/include/private/db.php';
    session_start();

    $scrollAmount = 500;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./include/CSS/styles.css">
    <link rel="icon" type="image/x-icon" href="./include/images/logo.png">
    <script src="./include/JS/Station-search.js" defer></script>
    <script src="./include/JS/Journey-search.js" defer></script>
    <title>Home - TFL Ticket Tracker</title>
</head>
<body class="home-body">

    <?php require_once __DIR__ . '/./include/Templates/home_header.php'; ?>

    <main class="home-container">
        <div class="home-welcome">
            <h1>Welcome to TFL Ticket Tracker</h1>
            <p>This is the homepage of the TFL Ticket Tracker application.</p>
        </div>
    </main>

    
    <div class="journey-planner">
        <h2>Plan Your Journey</h2>
        <form id="journey-search-form" data-station-api="./api/Station_search.php">
            <div class="journey-fields">

                <div class="journey-field station-field">
                    <label for="from">From:</label>
                    <input
                        type="text"
                        id="from"
                        name="from"
                        placeholder="Search departure station"
                        autocomplete="off"
                        required
                    >
                    <input type="hidden" id="from-id" name="from_id">
                    <div id="from-suggestions" class="station-suggestions"></div>
                </div>

                <div class="journey-field">
                    <label for="date">Date:</label>
                    <input type="date" id="date" name="date" required>
                </div>

                <div class="journey-field station-field">
                    <label for="to">To:</label>
                    <input
                        type="text"
                        id="to"
                        name="to"
                        placeholder="Search destination station"
                        autocomplete="off"
                        required
                    >
                    <input type="hidden" id="to-id" name="to_id">
                    <div id="to-suggestions" class="station-suggestions"></div>
                </div>

                <div class="journey-time-group">
                    <div class="journey-field">
                        <label for="time">Time:</label>
                        <input type="time" id="time" name="time" required>
                    </div>

                    <div class="journey-field">
                        <label for="time-type">Time Type:</label>
                        <select id="time-type" name="time_is" required>
                            <option value="departing">Departure Time</option>
                            <option value="arriving">Arrival Time</option>
                        </select>
                    </div>
                </div>
            </div>
            <button type="submit">Plan Journey</button>
        </form>
    </div>

    <script>
        const scrollPixels = <?php echo json_encode((int)$scrollAmount); ?>;
    </script>

    <div id="journey-results" aria-live="polite"></div>

    <?php require_once __DIR__ . '/./include/Templates/footer.php'; ?>

</body>
</html>