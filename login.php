<?php
// =============================================
// StudySync - Login Page
// =============================================
require_once 'config.php';

if (isLoggedIn()) redirect('dashboard.php');

$errors = [];
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = sanitize($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if (empty($identifier)) $errors[] = 'Please enter your username or email.';
    if (empty($password))   $errors[] = 'Please enter your password.';

    if (empty($errors)) {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, first_name, last_name, username, email, password FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                // Set session
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['username']   = $user['username'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name']  = $user['last_name'];
                $_SESSION['email']      = $user['email'];

                redirect('dashboard.php');
            } else {
                $errors[] = 'Incorrect password. Please try again.';
            }
        } else {
            $errors[] = 'No account found with that username or email.';
        }

        $stmt->close();
        $db->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — StudySync</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="auth-wrapper">
    <!-- Left Panel -->
    <div class="auth-panel-left">
        <div class="auth-brand">
            <div class="auth-brand-logo">📚</div>
            <h1>Study<span>Sync</span></h1>
            <p>Your academic productivity hub</p>
        </div>
        <div class="auth-features">
            <div class="auth-feature-item">
                <span class="feat-icon">🎯</span>
                <div>
                    <strong>Stay on Track</strong>
                    Manage all your academic tasks
                </div>
            </div>
            <div class="auth-feature-item">
                <span class="feat-icon">⏰</span>
                <div>
                    <strong>Beat Deadlines</strong>
                    Visual tracking for every due date
                </div>
            </div>
            <div class="auth-feature-item">
                <span class="feat-icon">🚀</span>
                <div>
                    <strong>Boost Productivity</strong>
                    Monitor your progress daily
                </div>
            </div>
        </div>
    </div>

    <!-- Right Panel -->
    <div class="auth-panel-right">
        <div class="auth-form-box">
            <p class="section-label">Welcome Back</p>
            <h2>Sign in to StudySync</h2>
            <p class="auth-subtitle">Continue where you left off.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <span>⚠️</span>
                    <div><?= implode('<br>', $errors) ?></div>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['registered'])): ?>
                <div class="alert alert-success">
                    <span>✅</span>
                    <div>Account created! You can now log in.</div>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['logout'])): ?>
                <div class="alert alert-info">
                    <span>👋</span>
                    <div>You have been logged out. See you next time!</div>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" novalidate>
                <div class="form-group">
                    <label class="form-label">Username or Email</label>
                    <input
                        type="text"
                        name="identifier"
                        class="form-control"
                        placeholder="Enter your username or email"
                        value="<?= htmlspecialchars($identifier) ?>"
                        autofocus
                        required
                    >
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input
                        type="password"
                        name="password"
                        class="form-control"
                        placeholder="Enter your password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:0.5rem;">
                    Sign In →
                </button>
            </form>

            <hr class="divider">

            <p class="text-center" style="font-size:0.88rem; color:var(--text-muted);">
                Don't have an account? <a href="register.php">Create one for free</a>
            </p>
        </div>
    </div>
</div>

</body>
</html>
