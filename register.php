<?php
// =============================================
// StudySync - Registration Page
// =============================================
require_once 'config.php';

if (isLoggedIn()) redirect('dashboard.php');

$errors = [];
$success = '';
$form = ['first_name'=>'','last_name'=>'','username'=>'','email'=>'','course'=>'','year_level'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name  = sanitize($_POST['first_name'] ?? '');
    $last_name   = sanitize($_POST['last_name'] ?? '');
    $username    = sanitize($_POST['username'] ?? '');
    $email       = sanitize($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';
    $confirm_pw  = $_POST['confirm_password'] ?? '';
    $course      = sanitize($_POST['course'] ?? '');
    $year_level  = sanitize($_POST['year_level'] ?? '');

    $form = compact('first_name','last_name','username','email','course','year_level');

    // Validation
    if (empty($first_name)) $errors[] = 'First name is required.';
    if (empty($last_name))  $errors[] = 'Last name is required.';
    if (empty($username))   $errors[] = 'Username is required.';
    elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) $errors[] = 'Username must be 3–30 characters (letters, numbers, underscore).';
    if (empty($email))      $errors[] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm_pw) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $db = getDB();

        // Check duplicates
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = 'Username or email already exists. Please choose another.';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $ins = $db->prepare("INSERT INTO users (first_name, last_name, username, email, password, course, year_level) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $ins->bind_param("sssssss", $first_name, $last_name, $username, $email, $hashed, $course, $year_level);

            if ($ins->execute()) {
                $success = 'Account created successfully! You can now log in.';
                $form = ['first_name'=>'','last_name'=>'','username'=>'','email'=>'','course'=>'','year_level'=>''];
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
            $ins->close();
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
    <title>Register — StudySync</title>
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
                <span class="feat-icon">✅</span>
                <div>
                    <strong>Task Management</strong>
                    Create and track your academic tasks
                </div>
            </div>
            <div class="auth-feature-item">
                <span class="feat-icon">📅</span>
                <div>
                    <strong>Deadline Reminders</strong>
                    Never miss an important due date
                </div>
            </div>
            <div class="auth-feature-item">
                <span class="feat-icon">📊</span>
                <div>
                    <strong>Progress Tracking</strong>
                    Visualize your productivity stats
                </div>
            </div>
            <div class="auth-feature-item">
                <span class="feat-icon">👥</span>
                <div>
                    <strong>Collaboration</strong>
                    Work together with your group
                </div>
            </div>
        </div>
    </div>

    <!-- Right Panel -->
    <div class="auth-panel-right">
        <div class="auth-form-box">
            <p class="section-label">New Account</p>
            <h2>Create your profile</h2>
            <p class="auth-subtitle">Join StudySync and take control of your studies.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <span>⚠️</span>
                    <div><?= implode('<br>', $errors) ?></div>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <span>✅</span>
                    <div><?= $success ?> <a href="login.php">Log in now →</a></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" novalidate>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name" class="form-control" placeholder="Juan" value="<?= htmlspecialchars($form['first_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name" class="form-control" placeholder="Dela Cruz" value="<?= htmlspecialchars($form['last_name']) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="juandelacruz" value="<?= htmlspecialchars($form['username']) ?>" required>
                    <p class="form-hint">3–30 characters. Letters, numbers, and underscore only.</p>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="juan@email.com" value="<?= htmlspecialchars($form['email']) ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Course / Program</label>
                        <input type="text" name="course" class="form-control" placeholder="BS Computer Science" value="<?= htmlspecialchars($form['course']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Year Level</label>
                        <select name="year_level" class="form-control">
                            <option value="">Select...</option>
                            <?php
                            $levels = ['1st Year','2nd Year','3rd Year','4th Year','5th Year','Graduate'];
                            foreach ($levels as $l) {
                                $sel = $form['year_level'] === $l ? 'selected' : '';
                                echo "<option value=\"$l\" $sel>$l</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Min. 8 characters" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-full btn-lg">Create Account →</button>
            </form>

            <p class="text-center mt-2" style="font-size:0.88rem; color:var(--text-muted);">
                Already have an account? <a href="login.php">Sign in here</a>
            </p>
        </div>
    </div>
</div>

</body>
</html>
