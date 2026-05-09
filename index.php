<?php
// =============================================
// StudySync - Landing Page
// =============================================
require_once 'config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudySync — Collaborative Study Planner</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<section class="hero fade-in">
    <div class="hero-badge">✦ Academic Productivity Platform</div>
    <h1 class="display-title">Organize. <span>Collaborate.</span> Excel.</h1>
    <p>StudySync helps students manage tasks, meet deadlines, and coordinate group work — all in one clean, powerful platform.</p>
    <div class="hero-actions">
        <a href="register.php" class="btn btn-primary btn-lg">Get Started Free →</a>
        <a href="login.php" class="btn btn-secondary btn-lg">Sign In</a>
    </div>
</section>

<section class="features-grid">
    <div class="feature-card fade-in">
        <div class="feature-icon">📋</div>
        <h3>Task Management</h3>
        <p>Create, organize, and track your academic tasks with priority levels, due dates, and status updates.</p>
    </div>
    <div class="feature-card fade-in">
        <div class="feature-icon">📅</div>
        <h3>Deadline Tracking</h3>
        <p>Never miss a deadline again. Set due dates and receive visual indicators for upcoming and overdue tasks.</p>
    </div>
    <div class="feature-card fade-in">
        <div class="feature-icon">👥</div>
        <h3>Group Collaboration</h3>
        <p>Coordinate with classmates on shared tasks and group projects seamlessly.</p>
    </div>
    <div class="feature-card fade-in">
        <div class="feature-icon">📊</div>
        <h3>Progress Tracking</h3>
        <p>Monitor your completion rates and productivity with at-a-glance dashboard statistics.</p>
    </div>
    <div class="feature-card fade-in">
        <div class="feature-icon">🔒</div>
        <h3>Secure Accounts</h3>
        <p>Your data is protected with secure authentication and encrypted passwords.</p>
    </div>
    <div class="feature-card fade-in">
        <div class="feature-icon">⚡</div>
        <h3>Fast & Simple</h3>
        <p>A clean interface that gets out of your way so you can focus on what matters — your studies.</p>
    </div>
</section>

<footer class="footer">
    <p>© <?= date('Y') ?> <strong>StudySync</strong> — A Collaborative Study Planner and Task Management System</p>
    <p class="mt-1">Built for students, by students.</p>
</footer>

</body>
</html>
