<?php
session_start();
require 'db.php';

// ✅ Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>To Do List Manager</title>
    <link rel="stylesheet" href="style.css">
    <!-- SweetAlert for reminder popups -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Header Section -->
    <header>
        <nav>
            <a href="index.php">Login</a>
            <a href="Dashboard.php">Home</a>
            <a href="AddTask.php">Add Task</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <h1 class="head">Manage Your To-Do List Effortlessly with SmartTask Manager</h1>

    <!-- Welcome Section -->
    <section class="welcome">
        <h2><marquee>Welcome to My To-Do List Website</marquee></h2>
    </section>

    <div class="simple-carousel">
        <img id="carousel-image" src="carousel1.jpg" alt="Carousel Image">
    </div>

    <!-- Introduction Section -->
    <section class="intro">
        <p class="para">
            Welcome to TaskManager — your personal digital assistant designed to help you organize,
            prioritize, and achieve your goals efficiently.
            In today’s fast-paced world, managing time wisely is the key to success. Whether you’re a student juggling assignments,
            a professional balancing projects, or someone simply trying to stay on top of daily chores —
            our To-Do List app helps you plan your day with ease and confidence.
            Track your progress, set reminders, and never miss what matters most again.
            Let’s make productivity simple, smart, and satisfying.
        </p>
    </section>

    <!-- Time Management Section -->
    <section class="time-management">
        <h2>The Importance of Time Management</h2>
        <p class="para">
            Time is your most valuable resource — once it’s gone, it never returns.
            Good time management helps reduce stress, increase focus, and improve work-life balance.
            When you plan your day effectively, you gain control over your life instead of reacting to it.
            Our To-Do List helps you prioritize your goals, stay consistent, and build habits that lead to long-term success.
        </p>
    </section>

    <!-- Key Features Section -->
    <section class="features">
        <h2>Key Features</h2>
        <ul>
            <li><strong>Task Creation:</strong> Add, update, and delete tasks with a few clicks.</li>
            <li><strong>Categories:</strong> Organize your tasks under personal, work, or academic lists.</li>
            <li><strong>Sub-Tasks:</strong> Divide complex goals into smaller, achievable steps.</li>
            <li><strong>Reminders & Notifications:</strong> Never miss an important deadline again.</li>
            <li><strong>Auto Save:</strong> Your data stays safe even if you close your browser.</li>
        </ul>
    </section>

    <!-- Why Use Section -->
    <section class="why-use">
        <h2>Why Use a To-Do List?</h2>
        <p class="para">
            A to-do list helps you plan your day easily. It gives you a clear picture of what needs to be done
            and helps you avoid forgetting important tasks. It also improves your focus, reduces procrastination,
            and gives you a sense of achievement when you complete your tasks.
            Checking off completed tasks brings motivation and keeps you productive throughout the day.
        </p>
    </section>

    <!-- Images Section -->
    <img class="img" src="img1.jpg" alt="Time management">
    <img class="img" src="img2.jpg" alt="Time management">
    <img class="img" src="img3.jpg" alt="Time management">

    <!-- Get Started Section -->
    <section class="get-started">
        <h2>Start Getting Organized</h2>
        <p class="para">
            Begin by writing down your daily goals or assignments. Use the To-Do List page to add, edit,
            or remove your tasks as you complete them. Remember, success is achieved step by step —
            and organizing your time is the first one. Stay consistent, stay focused, and make every minute count!
        </p>
    </section>

    <!-- Benefits Section -->
    <section class="benefits">
        <h2>Benefits of Using a To-Do List</h2>
        <ul>
            <li>Keeps you organized and focused</li>
            <li>Improves your memory and clarity</li>
            <li>Reduces procrastination</li>
            <li>Boosts motivation and accountability</li>
            <li>Helps you measure progress and productivity</li>
        </ul>
        <p class="para">
            Every great achievement begins with a small, well-organized plan.<br>
            Stay focused. Stay consistent.<br>
            Let your To-Do List be the roadmap to your dreams — one task at a time.
        </p>
    </section>

    <!-- Tasks Section -->
    <section class="tasks">
        <h2>Your Tasks</h2>
        <p class="para">No tasks yet...</p>
    </section>

    <!-- ✅ Reminder Check Script -->
    <script>
function fetchReminders() {
    fetch('check.php')
        .then(res => res.json())
        .then(data => {
            if(data.length > 0){
                data.forEach(reminder => {
                    // Show popup
                    let taskName = reminder.taskname || '';
                    let subtaskName = reminder.subtaskname || '';
                    let message = taskName;
                    if(subtaskName) message += ' → ' + subtaskName;
                    alert(`Reminder: ${message} is due now!`);
                });
            }
        })
        .catch(err => console.error('Error fetching reminders:', err));
}

// Check reminders every 30 seconds
setInterval(fetchReminders, 30000);

// Optional: check immediately on page load
fetchReminders();
</script>

</body>
</html>
