<?php
// =============================================
// StudySync - Task Management (Full CRUD)
// =============================================
require_once 'config.php';
requireLogin();

$db  = getDB();
$uid = $_SESSION['user_id'];

$errors  = [];
$success = '';
$edit_task = null;

// ---- DELETE TASK ----
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $del = $db->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
    $del->bind_param("ii", $del_id, $uid);
    $del->execute();
    $del->close();
    header('Location: tasks.php?deleted=1');
    exit();
}

// ---- LOAD TASK FOR EDITING ----
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $ed = $db->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
    $ed->bind_param("ii", $edit_id, $uid);
    $ed->execute();
    $edit_task = $ed->get_result()->fetch_assoc();
    $ed->close();
}

// ---- SAVE TASK (Add or Edit) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_task'])) {
    $task_id    = (int)($_POST['task_id'] ?? 0);
    $title      = sanitize($_POST['title'] ?? '');
    $description= sanitize($_POST['description'] ?? '');
    $due_date   = $_POST['due_date'] ?? '';
    $priority   = in_array($_POST['priority'] ?? '', ['low','medium','high']) ? $_POST['priority'] : 'medium';
    $status     = in_array($_POST['status'] ?? '', ['pending','in_progress','completed']) ? $_POST['status'] : 'pending';
    $subject    = sanitize($_POST['subject'] ?? '');

    if (empty($title)) $errors[] = 'Task title is required.';
    if (!empty($due_date) && !strtotime($due_date)) $errors[] = 'Enter a valid due date.';
    $due_date_val = $due_date ?: null;

    if (empty($errors)) {
        if ($task_id > 0) {
            // Update
            $upd = $db->prepare("UPDATE tasks SET title=?, description=?, due_date=?, priority=?, status=?, subject=? WHERE id=? AND user_id=?");
            $upd->bind_param("ssssssii", $title, $description, $due_date_val, $priority, $status, $subject, $task_id, $uid);
            $upd->execute();
            $upd->close();
            $success = 'Task updated successfully!';
        } else {
            // Insert
            $ins = $db->prepare("INSERT INTO tasks (user_id, title, description, due_date, priority, status, subject) VALUES (?,?,?,?,?,?,?)");
            $ins->bind_param("issssss", $uid, $title, $description, $due_date_val, $priority, $status, $subject);
            $ins->execute();
            $ins->close();
            $success = 'Task created successfully!';
        }
        $edit_task = null;
    } else {
        // Re-populate form for editing
        $edit_task = compact('task_id','title','description','due_date','priority','status','subject');
        $edit_task['id'] = $task_id;
    }
}

// ---- FILTER & SEARCH ----
$filter_status   = $_GET['status'] ?? '';
$filter_priority = $_GET['priority'] ?? '';
$search          = sanitize($_GET['search'] ?? '');

$where = ["user_id = ?"];
$params = [$uid];
$types = "i";

if ($filter_status && in_array($filter_status, ['pending','in_progress','completed'])) {
    $where[] = "status = ?";
    $params[] = $filter_status;
    $types .= "s";
}
if ($filter_priority && in_array($filter_priority, ['low','medium','high'])) {
    $where[] = "priority = ?";
    $params[] = $filter_priority;
    $types .= "s";
}
if ($search) {
    $where[] = "(title LIKE ? OR subject LIKE ? OR description LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

$where_sql = implode(' AND ', $where);
$sql = "SELECT * FROM tasks WHERE $where_sql ORDER BY FIELD(status,'in_progress','pending','completed'), priority DESC, due_date ASC";
$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$db->close();

$show_modal = isset($_GET['action']) && $_GET['action'] === 'new' || !empty($errors) || $edit_task;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tasks — StudySync</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="page-container fade-in">

    <div class="page-header">
        <div>
            <p class="section-label">Manage</p>
            <h1>My Tasks</h1>
            <p><?= count($tasks) ?> task<?= count($tasks) !== 1 ? 's' : '' ?> found</p>
        </div>
        <button class="btn btn-primary" onclick="openModal()">+ New Task</button>
    </div>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success"><span>🗑️</span><div>Task deleted successfully.</div></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><span>✅</span><div><?= $success ?></div></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="card mb-2">
        <div class="card-body" style="padding:1rem 1.25rem;">
            <form method="GET" action="tasks.php" style="display:flex; flex-wrap:wrap; gap:0.75rem; align-items:center;">
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    style="max-width:220px; margin:0;"
                    placeholder="🔍 Search tasks..."
                    value="<?= htmlspecialchars($search) ?>"
                >
                <select name="status" class="form-control" style="max-width:160px; margin:0;">
                    <option value="">All Statuses</option>
                    <option value="pending" <?= $filter_status==='pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="in_progress" <?= $filter_status==='in_progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="completed" <?= $filter_status==='completed' ? 'selected' : '' ?>>Completed</option>
                </select>
                <select name="priority" class="form-control" style="max-width:160px; margin:0;">
                    <option value="">All Priorities</option>
                    <option value="high" <?= $filter_priority==='high' ? 'selected' : '' ?>>High</option>
                    <option value="medium" <?= $filter_priority==='medium' ? 'selected' : '' ?>>Medium</option>
                    <option value="low" <?= $filter_priority==='low' ? 'selected' : '' ?>>Low</option>
                </select>
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                <?php if ($search || $filter_status || $filter_priority): ?>
                    <a href="tasks.php" class="btn btn-secondary btn-sm">✕ Clear</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Task Table -->
    <div class="card">
        <?php if (empty($tasks)): ?>
            <div class="empty-state">
                <div class="empty-icon">📋</div>
                <h3><?= ($search || $filter_status || $filter_priority) ? 'No tasks match your filters.' : 'No tasks yet!' ?></h3>
                <p><?= ($search || $filter_status || $filter_priority) ? 'Try adjusting your search or filters.' : 'Click "+ New Task" to create your first task.' ?></p>
                <?php if (!$search && !$filter_status && !$filter_priority): ?>
                    <button class="btn btn-primary btn-sm mt-2" onclick="openModal()">+ Add Task</button>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Subject</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Due Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tasks as $task):
                            $is_overdue = $task['due_date'] && strtotime($task['due_date']) < strtotime('today') && $task['status'] !== 'completed';
                        ?>
                        <tr>
                            <td>
                                <div style="font-weight:500; color:var(--white);"><?= htmlspecialchars($task['title']) ?></div>
                                <?php if ($task['description']): ?>
                                    <div style="font-size:0.76rem; color:var(--text-muted); margin-top:2px; max-width:250px; overflow:hidden; white-space:nowrap; text-overflow:ellipsis;">
                                        <?= htmlspecialchars($task['description']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="color:var(--text-muted); font-size:0.86rem;"><?= htmlspecialchars($task['subject'] ?: '—') ?></td>
                            <td><span class="badge badge-<?= $task['priority'] ?>"><?= ucfirst($task['priority']) ?></span></td>
                            <td><span class="badge badge-<?= $task['status'] ?>"><?= ucwords(str_replace('_',' ',$task['status'])) ?></span></td>
                            <td>
                                <?php if ($task['due_date']): ?>
                                    <span style="font-size:0.86rem; color:<?= $is_overdue ? 'var(--danger-light)' : 'var(--text)' ?>;">
                                        <?= $is_overdue ? '⚠️ ' : '' ?><?= date('M j, Y', strtotime($task['due_date'])) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex; gap:0.4rem;">
                                    <a href="tasks.php?edit=<?= $task['id'] ?>" class="btn btn-secondary btn-sm" title="Edit">✏️</a>
                                    <a href="tasks.php?delete=<?= $task['id'] ?>" class="btn btn-danger btn-sm" title="Delete" onclick="return confirm('Delete this task?')">🗑️</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- Task Modal -->
<div class="modal-overlay <?= $show_modal ? 'open' : '' ?>" id="taskModal">
    <div class="modal">
        <div class="modal-header">
            <h3><?= $edit_task ? '✏️ Edit Task' : '+ New Task' ?></h3>
            <button class="modal-close" onclick="closeModal()">×</button>
        </div>
        <form method="POST" action="tasks.php" novalidate>
            <div class="modal-body">
                <input type="hidden" name="save_task" value="1">
                <input type="hidden" name="task_id" value="<?= $edit_task['id'] ?? 0 ?>">

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error"><span>⚠️</span><div><?= implode('<br>', $errors) ?></div></div>
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label">Task Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Finish Chapter 4 Essay" value="<?= htmlspecialchars($edit_task['title'] ?? '') ?>" required autofocus>
                </div>

                <div class="form-group">
                    <label class="form-label">Subject / Course</label>
                    <input type="text" name="subject" class="form-control" placeholder="e.g. English 101" value="<?= htmlspecialchars($edit_task['subject'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" placeholder="Add details or notes about this task..." style="min-height:80px;"><?= htmlspecialchars($edit_task['description'] ?? '') ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-control">
                            <?php foreach (['low','medium','high'] as $p): ?>
                                <option value="<?= $p ?>" <?= ($edit_task['priority'] ?? 'medium') === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-control">
                            <?php foreach (['pending','in_progress','completed'] as $s): ?>
                                <option value="<?= $s ?>" <?= ($edit_task['status'] ?? 'pending') === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Due Date</label>
                    <input type="date" name="due_date" class="form-control" value="<?= htmlspecialchars($edit_task['due_date'] ?? '') ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><?= $edit_task ? '💾 Save Changes' : '+ Create Task' ?></button>
            </div>
        </form>
    </div>
</div>

<footer class="footer">
    <p>© <?= date('Y') ?> StudySync — Collaborative Study Planner</p>
</footer>

<script>
function openModal() {
    document.getElementById('taskModal').classList.add('open');
}
function closeModal() {
    document.getElementById('taskModal').classList.remove('open');
}
// Close on overlay click
document.getElementById('taskModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

</body>
</html>
