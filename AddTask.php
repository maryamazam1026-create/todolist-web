<?php
session_start();
require 'db.php'; // PDO connection

ini_set('display_errors', 1);
error_reporting(E_ALL);

// ==========================
//  USER LOGIN CHECK
// ==========================
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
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

    echo "success";
    exit;
}

// ==========================
//  FETCH CATEGORIES
// ==========================
$stmt = $pdo->query("SELECT category_id, category_name FROM category");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================
//  FORM SUBMISSION
// ==========================
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $task_name = trim($_POST['task_name']);
    $description = trim($_POST['description']);
    $category_id = $_POST['category_id'];
    $due_date = $_POST['due_date'] ?: null;
    $subtasks = $_POST['subtask'] ?? [];
    $reminders = $_POST['reminder'] ?? [];

    if ($task_name !== "" && $category_id !== "") {

        // Insert task
        $stmt = $pdo->prepare("
            INSERT INTO task (user_id, task_name, description, status, created_at, due_date, category_id)
            VALUES (?, ?, ?, 'pending', NOW(), ?, ?)
        ");
        $stmt->execute([$user_id, $task_name, $description, $due_date, $category_id]);
        $task_id = $pdo->lastInsertId();

        // Subtasks + reminders
        foreach ($subtasks as $index => $subtask_name) {

            if (!empty($subtask_name)) {

                // Insert subtask
                $stmt = $pdo->prepare("
                    INSERT INTO subtask (task_id, subtask_name, status, created_at)
                    VALUES (?, ?, 'pending', NOW())
                ");
                $stmt->execute([$task_id, $subtask_name]);
                $subtask_id = $pdo->lastInsertId();

                // Insert reminders for this subtask
                if (isset($reminders[$index])) {
                    foreach ($reminders[$index] as $time) {
                        if (!empty($time)) {

                            // Flatpickr already gives proper format: Y-m-d H:i:S
                            $cleanTime = date("Y-m-d H:i:s", strtotime($time));

                            $stmt = $pdo->prepare("
                                INSERT INTO reminder (subtask_id, reminder_time, status, method)
                                VALUES (?, ?, 'pending', 'default')
                            ");
                            $stmt->execute([$subtask_id, $cleanTime]);
                        }
                    }
                }

            }
        }

        $message = "✔ Task Saved Successfully!";
    }
}

// ==========================
//  FETCH OLD TASKS
// ==========================
$stmt = $pdo->prepare("
    SELECT t.*, c.category_name 
    FROM task t 
    LEFT JOIN category c ON t.category_id = c.category_id 
    WHERE t.user_id = ? 
    ORDER BY t.created_at DESC
");
$stmt->execute([$user_id]);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Task - SmartTask Manager</title>
<link rel="stylesheet" href="style.css">

<!-- Flatpickr CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

</head>
<body>

<header>
<nav>
    <a href="index.php">Login</a>
    <a href="Dashboard.php">Home</a>
    <a href="AddTask.php">Add Task</a>
    <a href="logout.php">Logout</a>
</nav>
</header>

<h2>Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?> 👋</h2>

<?php if ($message): ?>
    <p class="success-msg"><?= $message ?></p>
<?php endif; ?>

<h3>Add New Task</h3>

<form method="POST">

    <label>Category:</label>
    <select name="category_id" required>
        <option value="">-- Select Category --</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['category_id'] ?>">
                <?= htmlspecialchars($cat['category_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Task Name:</label>
    <input type="text" name="task_name" required>

    <label>Description:</label>
    <textarea name="description"></textarea>

    <label>Due Date:</label>
    <input type="date" name="due_date">

    <h4>Subtasks & Reminders</h4>

    <div id="subtasksContainer">
        <div class="subtaskRow">
            <input type="text" name="subtask[]" placeholder="Subtask" required>

            <div class="remindersContainer">
                <input type="text" name="reminder[0][]" class="reminderRow datetimePicker">
            </div>

            <button type="button" class="addReminderBtn">+ Add Reminder</button>
        </div>
    </div><br></br>

    <button type="button" id="addSubtaskBtn">+ Add Another Subtask</button>
    <br><br>

    <button type="submit">Save Task</button>
</form>

<hr>

<h3>Your Saved Tasks</h3>

<?php if ($tasks): ?>
    <?php foreach ($tasks as $task): ?>
        <div class="task" id="task-<?= $task['task_id'] ?>">
            <strong><?= htmlspecialchars($task['task_name']) ?></strong>
            <small>(<?= htmlspecialchars($task['category_name']) ?>)</small><br>
            <?= htmlspecialchars($task['description']) ?><br>
            <small>Due: <?= $task['due_date'] ?: 'N/A' ?></small>

            <br><br>
            <button class="deleteBtn" data-id="<?= $task['task_id'] ?>" style="color:red;font-weight:bold;">
                 Delete Task
            </button>
        </div>
        <hr>
    <?php endforeach; ?>
<?php else: ?>
    <p>No tasks yet.</p>
<?php endif; ?>

<script>
let subtaskCount = 1;

// =============================
// INIT FLATPICKR
// =============================
function initDatePickers() {
    flatpickr(".datetimePicker", {
        enableTime: true,
        time_24hr: true,
        enableSeconds: true,
        dateFormat: "Y-m-d H:i:S"
    });
}

// Initialize on load
initDatePickers();


// Add another subtask
document.getElementById("addSubtaskBtn").onclick = () => {
    let container = document.getElementById("subtasksContainer");
    let block = document.createElement("div");
    block.classList.add("subtaskRow");

    block.innerHTML = `
        <input type="text" name="subtask[]" placeholder="Subtask" required>
        <div class="remindersContainer">
            <input type="text" name="reminder[${subtaskCount}][]" class="reminderRow datetimePicker">
        </div>
        <button type="button" class="addReminderBtn">+ Add Reminder</button>
    `;

    container.appendChild(block);
    subtaskCount++;

    initDatePickers(); // reinitialize
};

// Add reminder inside correct subtask
document.getElementById("subtasksContainer").addEventListener("click", (e) => {
    if (e.target.classList.contains("addReminderBtn")) {

        let parent = e.target.parentElement;
        let remindersContainer = parent.querySelector(".remindersContainer");
        let index = [...document.querySelectorAll('.subtaskRow')].indexOf(parent);

        let input = document.createElement("input");
        input.type = "text";
        input.name = `reminder[${index}][]`;
        input.classList.add("reminderRow", "datetimePicker");

        remindersContainer.appendChild(input);
        initDatePickers();
    }
});

// ============================
// DELETE TASK USING AJAX
// ============================
document.addEventListener("click", function(e) {
    if (e.target.classList.contains("deleteBtn")) {
        let id = e.target.getAttribute("data-id");

        if (confirm("Are you sure you want to delete this task?")) {
            fetch("AddTask.php?delete_task=" + id)
                .then(response => response.text())
                .then(data => {
                    if (data.trim() === "success") {
                        document.getElementById("task-" + id).remove();
                    } else {
                        alert("Error deleting task: " + data);
                    }
                });
        }
    }
});
</script>

</body>
</html>
