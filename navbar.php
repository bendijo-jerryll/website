<?php
// =============================================
// StudySync - Navbar Include
// =============================================
if (session_status() === PHP_SESSION_NONE) session_start();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <a href="index.php" class="navbar-brand">
        <div class="brand-icon">📚</div>
        Study<span>Sync</span>
    </a>

    <ul class="navbar-nav">
        <?php if (isLoggedIn()): ?>
            <li>
                <a href="dashboard.php" class="nav-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                    🏠 Dashboard
                </a>
            </li>
            <li>
                <a href="tasks.php" class="nav-link <?= $current_page === 'tasks.php' ? 'active' : '' ?>">
                    ✅ Tasks
                </a>
            </li>
            <div class="nav-divider"></div>
            <li>
                <a href="profile.php" class="user-pill">
                    <div class="avatar-sm">
                        <?= strtoupper(substr($_SESSION['first_name'] ?? 'U', 0, 1)) ?>
                    </div>
                    <?= htmlspecialchars($_SESSION['first_name'] ?? 'User') ?>
                </a>
            </li>
            <li>
                <a href="logout.php" class="nav-link" title="Logout">🚪</a>
            </li>
        <?php else: ?>
            <li><a href="login.php" class="nav-link <?= $current_page === 'login.php' ? 'active' : '' ?>">Login</a></li>
            <li><a href="register.php" class="btn btn-primary btn-sm">Sign Up</a></li>
        <?php endif; ?>
    </ul>
</nav>
