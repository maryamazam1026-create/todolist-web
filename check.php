<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

// ✅ Must be logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$user_id = $_SESSION['user_id'];
$currentTime = date("Y-m-d H:i:s");

// ✅ Fetch due reminders (including task and subtask names)
$query = "
    SELECT r.reminder_id, r.reminder_time, t.task_name, s.subtask_name
    FROM reminder r
    LEFT JOIN subtask s ON r.subtask_id = s.subtask_id
    LEFT JOIN task t ON s.task_id = t.task_id
    WHERE t.user_id = ?
      AND r.status = 'pending'
      AND r.reminder_time <= ?
";

$stmt = $pdo->prepare($query);
$stmt->execute([$user_id, $currentTime]);
$reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ✅ Mark fetched reminders as sent
$updateStmt = $pdo->prepare("UPDATE reminder SET status='sent' WHERE reminder_id=?");
foreach ($reminders as $r) {
    $updateStmt->execute([$r['reminder_id']]);
}

// ✅ Return JSON of due reminders
echo json_encode($reminders);
