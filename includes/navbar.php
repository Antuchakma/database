<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="/bhalobasha/">Bhalo-Basha</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'apartments.php' ? 'active' : ''; ?>" href="/bhalobasha/views/apartments.php">Apartments</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'roommates.php' ? 'active' : ''; ?>" href="/bhalobasha/views/roommates.php">Find Roommate</a>
                </li>
                <?php if ($auth->isLoggedIn() && $auth->getCurrentUser()['user_type'] === 'student'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'favorites.php' ? 'active' : ''; ?>" href="/bhalobasha/views/favorites.php">Favorites</a>
                </li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <?php if ($auth->isLoggedIn()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'messages.php' ? 'active' : ''; ?>" href="/bhalobasha/views/messages.php">
                            <i class="bi bi-envelope"></i>
                            Messages
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'bookings.php' ? 'active' : ''; ?>" href="/bhalobasha/views/bookings.php">
                            <i class="bi bi-calendar-check"></i>
                            Bookings
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i>
                            <?php 
                            $currentUser = $auth->getCurrentUser();
                            echo htmlspecialchars($currentUser['username']); 
                            ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="/bhalobasha/views/dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item" href="/bhalobasha/views/profile.php">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/bhalobasha/logout.php">Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'login.php' ? 'active' : ''; ?>" href="/bhalobasha/views/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'register.php' ? 'active' : ''; ?>" href="/bhalobasha/views/register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>