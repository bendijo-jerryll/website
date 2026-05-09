<?php
// =============================================
// StudySync - Dashboard
// =============================================
require_once 'config.php';
requireLogin();

$db = getDB();
$uid = $_SESSION['user_id'];

// Stats
$stats_q = $db->prepare("
    SELECT
        COUNT(*) as total,
        SUM(status='completed') as completed,
        SUM(status='in_progress') as in_progress,
        SUM(status='pending') as pending,
        SUM(due_date < CURDATE() AND status != 'completed') as overdue,
        SUM(due_date = CURDATE() AND status != 'completed') as due_today
    FROM tasks WHERE user_id = ?
");
$stats_q->bind_param("i", $uid);
$stats_q->execute();
$stats = $stats_q->get_result()->fetch_assoc();
$stats_q->close();

// Recent tasks
$recent_q = $db->prepare("
    SELECT * FROM tasks WHERE user_id = ?
    ORDER BY created_at DESC LIMIT 5
");
$recent_q->bind_param("i", $uid);
$recent_q->execute();
$recent_tasks = $recent_q->get_result()->fetch_all(MYSQLI_ASSOC);
$recent_q->close();

// Upcoming due tasks (next 7 days)
$upcoming_q = $db->prepare("
    SELECT * FROM tasks
    WHERE user_id = ? AND status != 'completed'
    AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY due_date ASC LIMIT 5
");
$upcoming_q->bind_param("i", $uid);
$upcoming_q->execute();
$upcoming = $upcoming_q->get_result()->fetch_all(MYSQLI_ASSOC);
$upcoming_q->close();

$db->close();

$completion_rate = $stats['total'] > 0
    ? round(($stats['completed'] / $stats['total']) * 100)
    : 0;

$greeting_hour = (int)date('G');
$greeting = $greeting_hour < 12 ? 'Good morning' : ($greeting_hour < 17 ? 'Good afternoon' : 'Good evening');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — StudySync</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="page-container fade-in">

    <!-- Header -->
    <div class="page-header">
        <div>
            <p class="section-label"><?= $greeting ?></p>
            <h1><?= htmlspecialchars($_SESSION['first_name']) ?>'s Dashboard</h1>
            <p><?= date('l, F j, Y') ?></p>
        </div>
        <a href="tasks.php?action=new" class="btn btn-primary">+ New Task</a>
    </div>

    <!-- Stats Row -->
    <div class="stats-row">
        <div class="stat-card accent">
            <div class="stat-label">Total Tasks</div>
            <div class="stat-value"><?= $stats['total'] ?? 0 ?></div>
            <div class="stat-sub">All time</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Completed</div>
            <div class="stat-value" style="color:var(--success);"><?= $stats['completed'] ?? 0 ?></div>
            <div class="stat-sub"><?= $completion_rate ?>% completion rate</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">In Progress</div>
            <div class="stat-value" style="color:var(--info);"><?= $stats['in_progress'] ?? 0 ?></div>
            <div class="stat-sub">Currently working on</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending</div>
            <div class="stat-value"><?= $stats['pending'] ?? 0 ?></div>
            <div class="stat-sub">Not started yet</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Overdue</div>
            <div class="stat-value" style="color:var(--danger-light);"><?= $stats['overdue'] ?? 0 ?></div>
            <div class="stat-sub">Need attention</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Due Today</div>
            <div class="stat-value" style="color:var(--amber);"><?= $stats['due_today'] ?? 0 ?></div>
            <div class="stat-sub"><?= date('M j') ?></div>
        </div>
    </div>

    <!-- Progress Bar -->
    <?php if ($stats['total'] > 0): ?>
    <div class="card mb-2">
        <div class="card-body" style="padding:1.25rem 1.5rem;">
            <div style="display:flex; justify-content:space-between; margin-bottom:0.6rem;">
                <span style="font-size:0.85rem; font-weight:600; color:var(--text);">Overall Completion</span>
                <span style="font-size:0.85rem; color:var(--amber); font-weight:700;"><?= $completion_rate ?>%</span>
            </div>
            <div style="height:8px; background:rgba(255,255,255,0.06); border-radius:100px; overflow:hidden;">
                <div style="height:100%; width:<?= $completion_rate ?>%; background:linear-gradient(90deg, var(--amber), #10B981); border-radius:100px; transition:width 0.8s ease;"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Two Column Layout -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; margin-top:1rem;">

        <!-- Recent Tasks -->
        <div class="card">
            <div class="card-header">
                <h3>🕐 Recent Tasks</h3>
                <a href="tasks.php" class="btn btn-secondary btn-sm">View All</a>
            </div>
            <?php if (empty($recent_tasks)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📝</div>
                    <h3>No tasks yet</h3>
                    <p>Create your first task to get started!</p>
                    <a href="tasks.php?action=new" class="btn btn-primary btn-sm mt-2">+ Add Task</a>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Task</th>
                                <th>Priority</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_tasks as $task): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:500; color:var(--white);"><?= htmlspecialchars($task['title']) ?></div>
                                    <?php if ($task['subject']): ?>
                                    <div style="font-size:0.76rem; color:var(--text-muted);"><?= htmlspecialchars($task['subject']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-<?= $task['priority'] ?>"><?= ucfirst($task['priority']) ?></span></td>
                                <td><span class="badge badge-<?= $task['status'] ?>"><?= ucwords(str_replace('_',' ',$task['status'])) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Upcoming Due -->
        <div class="card">
            <div class="card-header">
                <h3>📅 Upcoming (7 days)</h3>
                <a href="tasks.php" class="btn btn-secondary btn-sm">View All</a>
            </div>
            <?php if (empty($upcoming)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🎉</div>
                    <h3>All clear!</h3>
                    <p>No tasks due in the next 7 days.</p>
                </div>
            <?php else: ?>
                <div style="padding:0.5rem 0;">
                    <?php foreach ($upcoming as $task):
                        $due = strtotime($task['due_date']);
                        $today = strtotime('today');
                        $days_left = (int)(($due - $today) / 86400);
                        $due_label = $days_left === 0 ? 'Due today' : "Due in $days_left day" . ($days_left !== 1 ? 's' : '');
                        $due_color = $days_left === 0 ? 'var(--danger-light)' : ($days_left <= 2 ? 'var(--amber)' : 'var(--text-muted)');
                    ?>
                    <div style="padding:0.85rem 1.5rem; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between;">
                        <div>
                            <div style="font-weight:500; color:var(--white); font-size:0.9rem;"><?= htmlspecialchars($task['title']) ?></div>
                            <div style="font-size:0.78rem; color:var(--text-muted); margin-top:0.15rem;">
                                <?= date('M j, Y', strtotime($task['due_date'])) ?>
                            </div>
                        </div>
                        <div style="display:flex; flex-direction:column; align-items:flex-end; gap:0.3rem;">
                            <span class="badge badge-<?= $task['priority'] ?>"><?= ucfirst($task['priority']) ?></span>
                            <span style="font-size:0.72rem; color:<?= $due_color ?>; font-weight:600;"><?= $due_label ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<footer class="footer">
    <p>© <?= date('Y') ?> StudySync — Collaborative Study Planner</p>
</footer>

</body>
</html>
