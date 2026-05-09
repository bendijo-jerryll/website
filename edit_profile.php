<?php
// =============================================
// StudySync - Edit Profile Page
// =============================================
require_once 'config.php';
requireLogin();

$db = getDB();

// Fetch current user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$errors   = [];
$success  = '';
$pw_errors  = [];
$pw_success = '';

// ---- Handle Profile Info Update ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name  = sanitize($_POST['first_name'] ?? '');
    $last_name   = sanitize($_POST['last_name'] ?? '');
    $username    = sanitize($_POST['username'] ?? '');
    $email       = sanitize($_POST['email'] ?? '');
    $course      = sanitize($_POST['course'] ?? '');
    $year_level  = sanitize($_POST['year_level'] ?? '');
    $bio         = sanitize($_POST['bio'] ?? '');

    if (empty($first_name)) $errors[] = 'First name is required.';
    if (empty($last_name))  $errors[] = 'Last name is required.';
    if (empty($username))   $errors[] = 'Username is required.';
    elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) $errors[] = 'Username: 3–30 chars, letters/numbers/underscore.';
    if (empty($email))      $errors[] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';

    if (empty($errors)) {
        // Check duplicate username/email excluding self
        $check = $db->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $check->bind_param("ssi", $username, $email, $_SESSION['user_id']);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $errors[] = 'Username or email already taken by another account.';
        } else {
            $upd = $db->prepare("UPDATE users SET first_name=?, last_name=?, username=?, email=?, course=?, year_level=?, bio=? WHERE id=?");
            $upd->bind_param("sssssssi", $first_name, $last_name, $username, $email, $course, $year_level, $bio, $_SESSION['user_id']);
            if ($upd->execute()) {
                // Update session
                $_SESSION['first_name'] = $first_name;
                $_SESSION['last_name']  = $last_name;
                $_SESSION['username']   = $username;
                $_SESSION['email']      = $email;
                // Refresh user data
                $user['first_name'] = $first_name;
                $user['last_name']  = $last_name;
                $user['username']   = $username;
                $user['email']      = $email;
                $user['course']     = $course;
                $user['year_level'] = $year_level;
                $user['bio']        = $bio;
                $success = 'Profile updated successfully!';
            } else {
                $errors[] = 'Update failed. Please try again.';
            }
            $upd->close();
        }
        $check->close();
    }
}

// ---- Handle Password Change ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_pw = $_POST['current_password'] ?? '';
    $new_pw     = $_POST['new_password'] ?? '';
    $confirm_pw = $_POST['confirm_new_password'] ?? '';

    if (empty($current_pw)) $pw_errors[] = 'Current password is required.';
    if (strlen($new_pw) < 8) $pw_errors[] = 'New password must be at least 8 characters.';
    if ($new_pw !== $confirm_pw) $pw_errors[] = 'New passwords do not match.';

    if (empty($pw_errors)) {
        if (!password_verify($current_pw, $user['password'])) {
            $pw_errors[] = 'Current password is incorrect.';
        } else {
            $hashed = password_hash($new_pw, PASSWORD_BCRYPT);
            $upd = $db->prepare("UPDATE users SET password=? WHERE id=?");
            $upd->bind_param("si", $hashed, $_SESSION['user_id']);
            if ($upd->execute()) {
                $pw_success = 'Password changed successfully!';
                $user['password'] = $hashed;
            } else {
                $pw_errors[] = 'Password change failed. Try again.';
            }
            $upd->close();
        }
    }
}

$db->close();
$initials = strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile — StudySync</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="profile-layout fade-in">

    <!-- Sidebar -->
    <div class="profile-sidebar">
        <div class="profile-card">
            <div class="avatar-lg"><?= $initials ?></div>
            <div class="profile-name"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></div>
            <div class="profile-username">@<?= htmlspecialchars($user['username']) ?></div>
        </div>

        <div class="card">
            <div class="card-body" style="padding:1rem;">
                <p class="section-label mb-1">Quick Nav</p>
                <div style="display:flex; flex-direction:column; gap:0.4rem;">
                    <a href="#profile-info" class="btn btn-secondary btn-sm">👤 Personal Info</a>
                    <a href="#change-password" class="btn btn-secondary btn-sm">🔐 Change Password</a>
                    <a href="profile.php" class="btn btn-outline btn-sm">← View Profile</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="profile-content">

        <!-- Profile Info -->
        <div class="card" id="profile-info">
            <div class="card-header">
                <h3>✏️ Edit Personal Information</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error"><span>⚠️</span><div><?= implode('<br>', $errors) ?></div></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><span>✅</span><div><?= $success ?></div></div>
                <?php endif; ?>

                <form method="POST" action="edit_profile.php#profile-info" novalidate>
                    <input type="hidden" name="update_profile" value="1">

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($user['first_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($user['last_name']) ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Course / Program</label>
                            <input type="text" name="course" class="form-control" placeholder="e.g. BS Computer Science" value="<?= htmlspecialchars($user['course']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Year Level</label>
                            <select name="year_level" class="form-control">
                                <option value="">Select...</option>
                                <?php
                                $levels = ['1st Year','2nd Year','3rd Year','4th Year','5th Year','Graduate'];
                                foreach ($levels as $l) {
                                    $sel = $user['year_level'] === $l ? 'selected' : '';
                                    echo "<option value=\"$l\" $sel>$l</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Bio <span style="color:var(--text-muted); font-weight:400;">(optional)</span></label>
                        <textarea name="bio" class="form-control" placeholder="Tell others a bit about yourself..."><?= htmlspecialchars($user['bio']) ?></textarea>
                    </div>

                    <div style="display:flex; gap:0.75rem; justify-content:flex-end;">
                        <a href="profile.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card" id="change-password">
            <div class="card-header"><h3>🔐 Change Password</h3></div>
            <div class="card-body">
                <?php if (!empty($pw_errors)): ?>
                    <div class="alert alert-error"><span>⚠️</span><div><?= implode('<br>', $pw_errors) ?></div></div>
                <?php endif; ?>
                <?php if ($pw_success): ?>
                    <div class="alert alert-success"><span>✅</span><div><?= $pw_success ?></div></div>
                <?php endif; ?>

                <form method="POST" action="edit_profile.php#change-password" novalidate>
                    <input type="hidden" name="change_password" value="1">

                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" placeholder="Enter your current password" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Min. 8 characters" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_new_password" class="form-control" placeholder="Repeat new password" required>
                        </div>
                    </div>

                    <div class="alert alert-info" style="margin-bottom:1.25rem;">
                        <span>ℹ️</span>
                        <div>Use a strong password with at least 8 characters, including letters and numbers.</div>
                    </div>

                    <div style="display:flex; justify-content:flex-end;">
                        <button type="submit" class="btn btn-primary">🔐 Update Password</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

</body>
</html>
