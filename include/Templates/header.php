<header class="site-header">
	<nav class="site-nav" aria-label="Main navigation">
		<a class="site-nav__link" href="../index.php">Home</a>
		<a class="site-nav__link" href="../tickets/view_tickets.php">My Tickets</a>
		<?php if (!empty($_SESSION['UUID'])): ?>
			<a class="site-nav__link" href="../auth/dashboard.php">Dashboard</a>
		<?php else: ?>
			<a class="site-nav__link" href="../auth/login.php">Login</a>
			<a class="site-nav__link" href="../auth/register.php">Register</a>
		<?php endif; ?>
	</nav>
</header>
