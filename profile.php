<?php
// =============================================
// StudySync - Profile Page (Read-Only View)
// =============================================
require_once 'config.php';
requireLogin();

$db = getDB();
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Task stats for this user
$stats_q = $db->prepare("
    SELECT
        COUNT(*) as total,
        SUM(status='completed') as completed,
        SUM(status='in_progress') as in_progress,
        SUM(status='pending') as pending,
        SUM(due_date < CURDATE() AND status != 'completed') as overdue
    FROM tasks WHERE user_id = ?
");
$stats_q->bind_param("i", $_SESSION['user_id']);
$stats_q->execute();
$stats = $stats_q->get_result()->fetch_assoc();
$stats_q->close();
$db->close();

$initials = strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1));
$member_since = date('F Y', strtotime($user['created_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — StudySync</title>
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
            <?php if ($user['year_level']): ?>
                <span class="profile-badge"><?= htmlspecialchars($user['year_level']) ?></span>
            <?php endif; ?>

            <ul class="profile-info-list">
                <li>
                    <span>✉️</span>
                    <div>
                        <span class="label">Email</span>
                        <span class="val"><?= htmlspecialchars($user['email']) ?></span>
                    </div>
                </li>
                <?php if ($user['course']): ?>
                <li>
                    <span>🎓</span>
                    <div>
                        <span class="label">Course</span>
                        <span class="val"><?= htmlspecialchars($user['course']) ?></span>
                    </div>
                </li>
                <?php endif; ?>
                <li>
                    <span>📅</span>
                    <div>
                        <span class="label">Member Since</span>
                        <span class="val"><?= $member_since ?></span>
                    </div>
                </li>
            </ul>
        </div>

        <!-- Task Stats -->
        <div class="card">
            <div class="card-header"><h3>📊 My Stats</h3></div>
            <div class="card-body">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                    <div style="text-align:center; padding:0.75rem; background:rgba(255,255,255,0.03); border-radius:8px; border:1px solid var(--border);">
                        <div style="font-family:'Playfair Display',serif; font-size:1.7rem; color:var(--amber);"><?= $stats['total'] ?? 0 ?></div>
                        <div style="font-size:0.72rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.06em;">Total Tasks</div>
                    </div>
                    <div style="text-align:center; padding:0.75rem; background:rgba(255,255,255,0.03); border-radius:8px; border:1px solid var(--border);">
                        <div style="font-family:'Playfair Display',serif; font-size:1.7rem; color:var(--success);"><?= $stats['completed'] ?? 0 ?></div>
                        <div style="font-size:0.72rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.06em;">Completed</div>
                    </div>
                    <div style="text-align:center; padding:0.75rem; background:rgba(255,255,255,0.03); border-radius:8px; border:1px solid var(--border);">
                        <div style="font-family:'Playfair Display',serif; font-size:1.7rem; color:var(--info);"><?= $stats['in_progress'] ?? 0 ?></div>
                        <div style="font-size:0.72rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.06em;">In Progress</div>
                    </div>
                    <div style="text-align:center; padding:0.75rem; background:rgba(255,255,255,0.03); border-radius:8px; border:1px solid var(--border);">
                        <div style="font-family:'Playfair Display',serif; font-size:1.7rem; color:var(--danger-light);"><?= $stats['overdue'] ?? 0 ?></div>
                        <div style="font-size:0.72rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.06em;">Overdue</div>
                    </div>
                </div>
            </div>
        </div>

        <a href="edit_profile.php" class="btn btn-primary btn-full">✏️ Edit Profile</a>
    </div>

    <!-- Main Content -->
    <div class="profile-content">
        <div class="card">
            <div class="card-header">
                <h3>👤 Personal Information</h3>
                <a href="edit_profile.php" class="btn btn-secondary btn-sm">Edit</a>
            </div>
            <div class="card-body">
                <div class="detail-row">
                    <div class="detail-item">
                        <div class="detail-label">First Name</div>
                        <div class="detail-value"><?= htmlspecialchars($user['first_name']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Last Name</div>
                        <div class="detail-value"><?= htmlspecialchars($user['last_name']) ?></div>
                    </div>
                </div>
                <hr class="divider">
                <div class="detail-row">
                    <div class="detail-item">
                        <div class="detail-label">Username</div>
                        <div class="detail-value">@<?= htmlspecialchars($user['username']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Email Address</div>
                        <div class="detail-value"><?= htmlspecialchars($user['email']) ?></div>
                    </div>
                </div>
                <hr class="divider">
                <div class="detail-row">
                    <div class="detail-item">
                        <div class="detail-label">Course / Program</div>
                        <div class="detail-value"><?= $user['course'] ? htmlspecialchars($user['course']) : '<span class="text-muted">Not set</span>' ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Year Level</div>
                        <div class="detail-value"><?= $user['year_level'] ? htmlspecialchars($user['year_level']) : '<span class="text-muted">Not set</span>' ?></div>
                    </div>
                </div>
                <?php if ($user['bio']): ?>
                <hr class="divider">
                <div class="detail-item">
                    <div class="detail-label">Bio</div>
                    <div class="detail-value" style="line-height:1.7;"><?= nl2br(htmlspecialchars($user['bio'])) ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3>🔐 Account Security</h3></div>
            <div class="card-body">
                <div class="detail-row">
                    <div class="detail-item">
                        <div class="detail-label">Password</div>
                        <div class="detail-value">••••••••••••</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Account Created</div>
                        <div class="detail-value"><?= date('F d, Y', strtotime($user['created_at'])) ?></div>
                    </div>
                </div>
                <div class="mt-2">
                    <a href="edit_profile.php#change-password" class="btn btn-outline btn-sm">Change Password</a>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>⚠️ Danger Zone</h3>
            </div>
            <div class="card-body">
                <p style="font-size:0.88rem; color:var(--text-muted); margin-bottom:1rem;">
                    Need to sign out? You can log out of your account securely.
                </p>
                <a href="logout.php" class="btn btn-danger btn-sm">🚪 Sign Out</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>
