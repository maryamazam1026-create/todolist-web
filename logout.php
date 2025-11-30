<?php
session_start();

// Destroy all session variables
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Logout - SmartTask Manager</title>
    <link rel="stylesheet" href="style.css">

</head>
<body>

<!-- Header Navigation -->
<header>
    <nav>
        <a href="index.php">Login</a>
        <a href="Dashboard.php">Home</a>
        <a href="AddTask.php">Add Task</a>
        <a href="Logout.php">Logout</a>
    </nav>
</header>

<!-- Logout Message Box -->
<div class="logout-box">
    <h2>You Have Been Logged Out</h2>
    <p>You are successfully logged out of your account.</p>
    <p>You will be redirected shortly...</p>

    <a href="index.php">Go to Login Page</a>
</div>

<!-- Auto Redirect After 3 Seconds -->
<script>
    setTimeout(() => {
        window.location.href = "index.php";
    }, 3000);
</script>

</body>
</html>
