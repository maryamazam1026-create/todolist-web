<?php
session_start();
require 'db.php'; // PDO connection

ini_set('display_errors', 1);
error_reporting(E_ALL);

// ==========================
//  LOGIN & ADMIN CHECK
// ==========================
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Only allow admin
if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    echo "<p style='color:red; text-align:center; margin-top:50px;'>Access Denied. Admins Only!</p>";
    exit;
}

$user_id = $_SESSION['user_id'];

// ==========================
//  DELETE TASK (AJAX)
// ==========================
if (isset($_GET['delete_task'])) {
    $task_id = intval($_GET['delete_task']);

    // Delete reminders → subtasks → task
    $pdo->prepare("DELETE FROM reminder WHERE subtask_id IN (SELECT subtask_id FROM subtask WHERE task_id = ?)")->execute([$task_id]);
    $pdo->prepare("DELETE FROM subtask WHERE task_id = ?")->execute([$task_id]);
    $pdo->prepare("DELETE FROM task WHERE task_id = ?")->execute([$task_id]);

    echo json_encode(['status' => 'success']);
    exit;
}

// ==========================
//  DELETE USER (AJAX)
// ==========================
if (isset($_GET['delete_user'])) {
    $delete_user_id = intval($_GET['delete_user']);

    // Delete all reminders of user's tasks
    $pdo->prepare("
        DELETE FROM reminder 
        WHERE subtask_id IN (
            SELECT subtask_id 
            FROM subtask 
            WHERE task_id IN (SELECT task_id FROM task WHERE user_id = ?)
        )
    ")->execute([$delete_user_id]);

    // Delete subtasks of this user's tasks
    $pdo->prepare("
        DELETE FROM subtask 
        WHERE task_id IN (SELECT task_id FROM task WHERE user_id = ?)
    ")->execute([$delete_user_id]);

    // Delete tasks
    $pdo->prepare("DELETE FROM task WHERE user_id = ?")->execute([$delete_user_id]);

    // Delete user itself
    $pdo->prepare("DELETE FROM users WHERE user_id = ?")->execute([$delete_user_id]);

    echo json_encode(['status' => 'success']);
    exit;
}

// ==========================
//  FETCH STATS
// ==========================
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalTasks = $pdo->query("SELECT COUNT(*) FROM task")->fetchColumn();

// ==========================
//  FETCH ALL USERS
// ==========================
$usersStmt = $pdo->query("SELECT user_id, user_name, user_email FROM users ORDER BY user_id ASC");
$users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================
//  FETCH ALL TASKS
// ==========================
$tasksStmt = $pdo->query("
    SELECT 
        t.task_id, t.task_name, t.status, t.due_date, t.created_at,
        u.user_name, u.user_email,
        c.category_name
    FROM task t
    JOIN users u ON t.user_id = u.user_id
    LEFT JOIN category c ON t.category_id = c.category_id
    ORDER BY t.created_at DESC
");
$tasks = $tasksStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel - SmartTask Manager</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .admin-container {
            width: 90%;
            max-width: 1100px;
            margin: 20px auto;
        }
        .admin-stats {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-bottom: 30px;
        }
        .admin-card {
            background:#111;
            color:#fff;
            padding:15px 25px;
            border-radius:10px;
            box-shadow:0 0 10px rgba(0,255,255,0.3);
            text-align:center;
            min-width:150px;
        }
        .admin-section-title {
            margin-top:30px;
            color:#11a599;
        }
        table.admin-table {
            width:100%;
            border-collapse: collapse;
            margin-top:10px;
            background:#111;
            color:#fff;
        }
        .admin-table th, .admin-table td {
            padding:10px;
            border-bottom:1px solid #333;
        }
        .admin-table th {
            background:#000;
            color:#11a599;
        }
        .admin-table tr:nth-child(even) {
            background:#171717;
        }
        .admin-table button {
            width:auto;
            padding:6px 10px;
            background:#d63031;
            color:#fff;
            border:none;
            border-radius:5px;
            cursor:pointer;
        }
        .admin-table button:hover {
            background:#ff4d4d;
        }
    </style>
</head>

<body>

<header>
    <nav>
        <a href="index.php">Login</a>
        <a href="Dashboard.php">Home</a>
        <a href="AddTask.php">Add Task</a>
        <a href="admin.php">Admin</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<h2>Admin Panel - SmartTask Manager</h2>
<p class="center">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?> (Admin)</p>

<div class="admin-container">

    <!-- Stats -->
    <div class="admin-stats">
        <div class="admin-card">
            <h3>Total Users</h3>
            <p><?= $totalUsers ?></p>
        </div>
        <div class="admin-card">
            <h3>Total Tasks</h3>
            <p><?= $totalTasks ?></p>
        </div>
    </div>

    <!-- Users List -->
    <h3 class="admin-section-title">All Users</h3>

    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>User Name</th>
                <th>Email</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($users as $u): ?>
                <tr id="user-row-<?= $u['user_id'] ?>">
                    <td><?= $u['user_id'] ?></td>
                    <td><?= htmlspecialchars($u['user_name']) ?></td>
                    <td><?= htmlspecialchars($u['user_email']) ?></td>
                    <td>
                        <?php if ($u['user_id'] != $user_id): ?>
                            <button class="deleteUserBtn" data-id="<?= $u['user_id'] ?>">Delete User</button>
                        <?php else: ?>
                            <small>(You)</small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Tasks List -->
    <h3 class="admin-section-title">All Tasks</h3>

    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Task Name</th>
                <th>User</th>
                <th>Email</th>
                <th>Category</th>
                <th>Status</th>
                <th>Due Date</th>
                <th>Created</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($tasks as $t): ?>
                <tr id="task-row-<?= $t['task_id'] ?>">
                    <td><?= $t['task_id'] ?></td>
                    <td><?= htmlspecialchars($t['task_name']) ?></td>
                    <td><?= htmlspecialchars($t['user_name']) ?></td>
                    <td><?= htmlspecialchars($t['user_email']) ?></td>
                    <td><?= htmlspecialchars($t['category_name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($t['status']) ?></td>
                    <td><?= $t['due_date'] ?: 'N/A' ?></td>
                    <td><?= $t['created_at'] ?></td>
                    <td>
                        <button class="deleteTaskBtn" data-id="<?= $t['task_id'] ?>">Delete Task</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</div>

<script>
// ============================
// DELETE TASK
// ============================
document.addEventListener("click", function(e) {
    if (e.target.classList.contains("deleteTaskBtn")) {

        let id = e.target.getAttribute("data-id");

        if (!confirm("Delete this task?")) return;

        fetch("admin.php?delete_task=" + id)
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    document.getElementById("task-row-" + id).remove();
                }
            });
    }

    // ============================
    // DELETE USER
    // ============================
    if (e.target.classList.contains("deleteUserBtn")) {

        let id = e.target.getAttribute("data-id");

        if (!confirm("Delete this user AND all their tasks?")) return;

        fetch("admin.php?delete_user=" + id)
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    document.getElementById("user-row-" + id).remove();
                }
            });
    }
});
</script>

</body>
</html>
