<!DOCTYPE html>
<html lang="en">
    <head>
        <link rel="stylesheet" href="../CSS/styles.css">
        <link rel="icon" type="image/x-icon" href="../include/images/logo.png">
        <title>Log out - TFL Ticket Tracker</title>
        <meta http-equiv="refresh" content="1; url='./login.php'" />
<body>
    <?php
        session_start();
	    session_destroy ();
    ?>
    <div class="textmiddle"><a href="./login.php">If you are not automaticaly redirected after 5 seconds please click here</a></div>
</body>
</head>
</html>